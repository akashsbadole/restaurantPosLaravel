<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Notifications\OrderStatusChanged;
use App\Services\Inventory\InventoryService;
use App\Services\Ordering\LoyaltyService;
use App\Services\Ordering\PaymentService;
use App\Services\Tax\TaxCalculator;
use App\Support\CurrentRestaurant;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class OrderController extends Controller
{
    public function __construct(
        private CurrentRestaurant $current,
        private InventoryService $inventory,
        private LoyaltyService $loyalty,
        private PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->current->restaurant();

        $query = $restaurant->orders()->with(['diningTable:id,name', 'waiter:id,name'])->withCount('items')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }

        return view('admin.orders.index', [
            'restaurant' => $restaurant,
            'orders' => $query->paginate(10)->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'activeStatus' => $request->string('status'),
            'activeType' => $request->string('type'),
            'activePaymentStatus' => $request->string('payment_status'),
        ]);
    }

    public function show(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items.modifiers', 'payments', 'creator', 'branch', 'diningTable', 'waiter', 'cancelledBy'])
            ->findOrFail($orderId);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $order->status->transitions(),
            'canManage' => $this->current->canManage() || $this->current->hasRole('cashier'),
            'menuItems' => $this->current->restaurant()->menuItems()->where('is_available', true)->orderBy('name')->get(),
        ]);
    }

    public function updateStatus(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', OrderStatus::values())],
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $this->current->restaurant()->orders()->with('items')->findOrFail($orderId);
        $next = OrderStatus::from($validated['status']);

        if ($order->status === $next) {
            $message = __('Order :code is already :status.', [
                'code' => $order->code,
                'status' => $next->label(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['status' => $message]);
            }

            return back()->with('status', $message);
        }

        if (! $order->status->canTransitionTo($next)) {
            $message = __('Cannot move order from :from to :to.', [
                'from' => $order->status->label(),
                'to' => $next->label(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        if ($next === OrderStatus::Cancelled && ! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }

        $from = $order->status;
        DB::transaction(function () use ($order, $next, $validated, $request) {
            $updates = ['status' => $next];
            if ($next === OrderStatus::Cancelled) {
                $updates['cancelled_reason'] = $validated['cancelled_reason'] ?? null;
                $updates['cancelled_at'] = now();
                $updates['cancelled_by'] = $request->user()?->id;

                $this->inventory->restoreForOrder($order);
            }
            $order->update($updates);
        });

        if ($next === OrderStatus::Completed) {
            $this->loyalty->award($order->load('customer'));
        }

        $order->restaurant->members()
            ->where('users.id', '!=', $request->user()?->id)
            ->get()
            ->each(fn ($member) => $member->notify(new OrderStatusChanged($order, $from, $next)));

        AuditLog::record('order.status_changed', $order, 'Order status changed', ['status' => $from->value], ['status' => $next->value, 'cancelled_reason' => $order->cancelled_reason]);

        $message = __('Order :code is now :status.', [
            'code' => $order->code,
            'status' => $next->label(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function settle(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        if (! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->findOrFail($orderId);
        $validated = $request->validate([
            'payment_method' => ['nullable', 'required_without:payments', 'in:cash,upi,card'],
            'amount_paise' => ['nullable', 'required_without:payments', 'integer', 'min:1'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,upi,card'],
            'payments.*.amount_paise' => ['required_with:payments', 'integer', 'min:1'],
        ]);

        $payments = $validated['payments'] ?? [[
            'method' => $validated['payment_method'],
            'amount_paise' => $validated['amount_paise'],
        ]];

        $total = array_sum(array_map(fn ($p) => (int) $p['amount_paise'], $payments));
        $amount = min($total, (int) $order->due_paise);
        if ($amount <= 0) {
            $message = __('Order is already settled.');

            if ($request->expectsJson()) {
                return response()->json(['status' => $message]);
            }

            return back()->with('status', $message);
        }

        $shift = $this->current->user()
            ? Shift::query()
                ->where('user_id', $this->current->user()->id)
                ->where('status', Shift::STATUS_OPEN)
                ->value('id')
            : null;

        $this->payments->record($order, $payments, $shift ? Shift::find($shift) : null);

        AuditLog::record('order.payment_settled', $order, 'Order payment settled', null, [
            'amount_paise' => $amount,
            'payments' => $payments,
            'paid_paise' => $order->paid_paise,
            'due_paise' => $order->due_paise,
        ]);

        $message = __('Payment recorded for :code.', ['code' => $order->code]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function settleSplit(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        if (! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->with('items')->findOrFail($orderId);
        $validated = $request->validate([
            'guest_label' => ['required', 'string', 'max:60'],
            'payment_method' => ['required', 'in:cash,upi,card'],
        ]);

        $label = $validated['guest_label'];
        $items = $order->items->where('guest_label', $label);
        if ($items->isEmpty()) {
            $message = __('No items assigned to that guest.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $subtotal = (int) $items->sum('line_total_paise');
        $share = $order->total_paise > 0 ? (int) round($subtotal * $order->total_paise / max(1, $order->subtotal_paise)) : $subtotal;
        $amount = min($share, (int) $order->due_paise);

        if ($amount <= 0) {
            $message = __('Order is already settled.');

            if ($request->expectsJson()) {
                return response()->json(['status' => $message]);
            }

            return back()->with('status', $message);
        }

        $shift = $this->current->user()
            ? Shift::query()
                ->where('user_id', $this->current->user()->id)
                ->where('status', Shift::STATUS_OPEN)
                ->value('id')
            : null;

        $this->payments->record($order, [[
            'method' => $validated['payment_method'],
            'amount_paise' => $amount,
        ]], $shift ? Shift::find($shift) : null);

        AuditLog::record('order.payment_settled', $order, 'Split payment settled', null, [
            'guest_label' => $label,
            'amount_paise' => $amount,
        ]);

        $message = __('Payment recorded for :code.', ['code' => $order->code]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function assignSplit(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        if (! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->with('items')->findOrFail($orderId);
        $validated = $request->validate([
            'labels' => ['required', 'array'],
            'labels.*.item_id' => ['required', 'integer'],
            'labels.*.guest_label' => ['nullable', 'string', 'max:60'],
        ]);

        $byId = $order->items->keyBy('id');
        foreach ($validated['labels'] as $row) {
            $item = $byId->get((int) $row['item_id']);
            if ($item) {
                $item->update(['guest_label' => $row['guest_label'] ?: null]);
            }
        }

        $message = __('Split labels updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function refund(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        if (! $this->current->canManage()) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->with('items')->findOrFail($orderId);
        $validated = $request->validate([
            'refund_paise' => ['required', 'integer', 'min:1', 'max:'.max(1, (int) $order->paid_paise)],
            'refund_reason' => ['nullable', 'string', 'max:255'],
            'restock' => ['nullable', 'boolean'],
        ]);
        $refund = min((int) $validated['refund_paise'], (int) $order->paid_paise);
        $firstRefund = ((int) ($order->refund_paise ?? 0)) === 0;
        $restock = $request->boolean('restock');

        DB::transaction(function () use ($order, $refund, $validated, $firstRefund, $restock) {
            $order->update([
                'refund_paise' => (int) ($order->refund_paise ?? 0) + $refund,
                'refund_reason' => $validated['refund_reason'] ?? $order->refund_reason,
                'refunded_at' => now(),
            ]);

            if ($restock && $firstRefund) {
                $this->inventory->restoreForOrder($order);
            }
        });

        AuditLog::record('order.refunded', $order, 'Order refund recorded', null, [
            'refund_paise' => $refund,
            'reason' => $validated['refund_reason'] ?? $order->refund_reason,
            'restock' => $restock,
        ]);

        $message = __('Refund recorded for :code.', ['code' => $order->code]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function updateItems(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        if (! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }
        $restaurant = $this->current->restaurant();
        $order = $restaurant->orders()->with('items')->findOrFail($orderId);

        if ($order->status !== OrderStatus::Pending) {
            $message = __('Items can only be edited while the order is pending.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['nullable', 'integer'],
            'items.*.qty' => ['nullable', 'integer', 'min:0', 'max:999'],
            'discount_paise' => ['nullable', 'integer', 'min:0'],
        ]);

        $selected = array_values(array_filter($validated['items'], fn ($l) => ! empty($l['menu_item_id']) && (int) ($l['qty'] ?? 0) > 0));
        if ($selected === []) {
            $message = __('Please keep at least one item.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }
        $validated['items'] = $selected;

        $menuItems = $restaurant->menuItems()
            ->whereIn('id', array_column($validated['items'], 'menu_item_id'))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($order, $validated, $menuItems, $restaurant) {
            // reverse old stock
            $this->inventory->restoreForOrder($order);

            $order->items()->delete();

            $lines = [];
            $subtotal = 0;
            foreach ($validated['items'] as $line) {
                $menuItem = $menuItems->get((int) $line['menu_item_id']);
                if ($menuItem === null || ! $menuItem->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => __('A selected item is unavailable or sold out.'),
                    ]);
                }
                $qty = (int) $line['qty'];
                $lineTotal = $menuItem->price_paise * $qty;
                $subtotal += $lineTotal;
                $lines[] = [
                    'menu_item_id' => $menuItem->id,
                    'name' => $menuItem->name,
                    'unit_price_paise' => $menuItem->price_paise,
                    'qty' => $qty,
                    'line_total_paise' => $lineTotal,
                ];
            }

            $discount = min((int) ($validated['discount_paise'] ?? $order->discount_paise), $subtotal);
            $taxable = $subtotal - $discount;
            $taxRate = (float) ($restaurant->setting('tax_rate') ?? 0);
            $regime = TaxCalculator::getRegimeForRestaurant($restaurant);
            $inclusive = $restaurant->tax_mode === 'inclusive';
            $break = app(TaxCalculator::class)->calculate($taxable, $taxRate, $regime, $inclusive);
            $tax = $break['total_tax'];
            $total = $inclusive ? $taxable : ($taxable + $tax);

            $order->update([
                'subtotal_paise' => $subtotal,
                'discount_paise' => $discount,
                'tax_paise' => $tax,
                'tax_rate' => $taxRate,
                'total_paise' => $total,
                'tax_regime' => $regime,
                'cgst_paise' => $break['cgst'],
                'sgst_paise' => $break['sgst'],
                'igst_paise' => $break['igst'],
                'vat_paise' => $break['vat'],
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            $order->load('items');
            $this->inventory->deductForOrder($order);
        });

        AuditLog::record('order.items_updated', $order, 'Order items updated', null, ['items' => count($validated['items'])]);

        $message = __('Order items updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function receipt(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items.modifiers', 'payments', 'restaurant', 'creator', 'branch', 'diningTable', 'waiter'])
            ->findOrFail($orderId);

        $restaurant = $order->restaurant;

        $upiQrSvg = '';
        $waText = '';
        if ($restaurant->setting('upi_id')) {
            $upiAmount = number_format($order->total_paise / 100, 2);
            $upiQrUrl = 'upi://pay?pa='.urlencode($restaurant->setting('upi_id'))
                .'&pn='.urlencode($restaurant->setting('upi_name') ?? $restaurant->name)
                .'&am='.urlencode($upiAmount)
                .'&cu='.$order->restaurant->currency
                .'&tn='.urlencode($order->code);
            $qrCode = QrCode::format('svg')
                ->size(220)
                ->margin(1)
                ->encoding('UTF-8')
                ->generate($upiQrUrl);
            $upiQrSvg = '<img src="data:image/svg+xml;base64,'.base64_encode((string) $qrCode).'" style="width:140px;height:140px;" alt="UPI QR">';
        }
        if ($restaurant->setting('whatsapp_number')) {
            $waText = $restaurant->name.' - '.$order->code.' - '.__('Total').' '.$order->restaurant->currency.' '.number_format($order->total_paise / 100, 2);
        }

        return view('admin.orders.receipt', [
            'order' => $order,
            'restaurant' => $restaurant,
            'upiQrSvg' => $upiQrSvg,
            'waText' => $waText,
        ]);
    }

    public function receiptPdf(int $orderId)
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items.modifiers', 'payments', 'restaurant', 'creator', 'branch', 'diningTable', 'waiter'])
            ->findOrFail($orderId);

        $restaurant = $order->restaurant;

        $upiQrSvg = '';
        if ($restaurant->setting('upi_id')) {
            $upiAmount = number_format($order->total_paise / 100, 2);
            $upiQrUrl = 'upi://pay?pa='.urlencode($restaurant->setting('upi_id'))
                .'&pn='.urlencode($restaurant->setting('upi_name') ?? $restaurant->name)
                .'&am='.urlencode($upiAmount)
                .'&cu='.$order->restaurant->currency
                .'&tn='.urlencode($order->code);
            $qrCode = QrCode::format('svg')
                ->size(220)
                ->margin(1)
                ->encoding('UTF-8')
                ->generate($upiQrUrl);
            $upiQrSvg = '<img src="data:image/svg+xml;base64,'.base64_encode((string) $qrCode).'" style="width:140px;height:140px;" alt="UPI QR">';
        }

        $html = view('admin.orders.receipt-pdf', [
            'order' => $order,
            'restaurant' => $restaurant,
            'upiQrSvg' => $upiQrSvg,
        ])->render();

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="receipt-'.$order->code.'.pdf"',
        ]);
    }

    public function kitchenTicket(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items.modifiers', 'restaurant', 'waiter', 'diningTable'])
            ->findOrFail($orderId);

        return view('admin.orders.kitchen-ticket', [
            'order' => $order,
            'restaurant' => $order->restaurant,
        ]);
    }
}
