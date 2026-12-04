<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Notifications\OrderStatusChanged;
use App\Support\CurrentRestaurant;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\QrCode;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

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
            ->with(['items', 'creator', 'branch', 'diningTable', 'waiter', 'cancelledBy'])
            ->findOrFail($orderId);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $order->status->transitions(),
            'canManage' => $this->current->canManage() || $this->current->hasRole('cashier'),
        ]);
    }

    public function updateStatus(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', OrderStatus::values())],
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $this->current->restaurant()->orders()->with('items')->findOrFail($orderId);
        $next = OrderStatus::from($validated['status']);

        if (! $order->status->canTransitionTo($next)) {
            return back()->with('error', __('Cannot move order from :from to :to.', [
                'from' => $order->status->label(),
                'to' => $next->label(),
            ]));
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

                foreach ($order->items as $item) {
                    if (! $item->menu_item_id) {
                        continue;
                    }
                    $inventory = Inventory::query()
                        ->where('restaurant_id', $order->restaurant_id)
                        ->where('menu_item_id', $item->menu_item_id)
                        ->lockForUpdate()
                        ->first();
                    if ($inventory) {
                        $newQty = (int) $inventory->quantity + (int) $item->qty;
                        $status = $newQty <= 0 ? 'out_of_stock' : ($newQty <= (int) $inventory->reorder_point ? 'low_stock' : 'in_stock');
                        $inventory->update(['quantity' => $newQty, 'status' => $status]);
                    }
                }
            }
            $order->update($updates);
        });

        $order->restaurant->members()
            ->where('users.id', '!=', $request->user()?->id)
            ->get()
            ->each(fn ($member) => $member->notify(new OrderStatusChanged($order, $from, $next)));

        AuditLog::record('order.status_changed', $order, 'Order status changed', ['status' => $from->value], ['status' => $next->value, 'cancelled_reason' => $order->cancelled_reason]);

        return back()->with('status', __('Order :code is now :status.', [
            'code' => $order->code,
            'status' => $next->label(),
        ]));
    }

    public function settle(Request $request, int $orderId): RedirectResponse
    {
        if (! $this->current->canManage() && ! $this->current->hasRole('cashier')) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->findOrFail($orderId);
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,upi,card'],
            'amount_paise' => ['nullable', 'integer', 'min:1'],
        ]);
        $amount = min((int) ($validated['amount_paise'] ?? $order->due_paise), (int) $order->due_paise);
        if ($amount <= 0) {
            return back()->with('status', __('Order is already settled.'));
        }
        $paid = (int) $order->paid_paise + $amount;
        $due = max((int) $order->total_paise - $paid, 0);
        $order->update([
            'payment_method' => $validated['payment_method'],
            'payment_status' => $due === 0 ? 'paid' : 'partial',
            'paid_paise' => $paid,
            'due_paise' => $due,
            'settled_at' => $due === 0 ? now() : $order->settled_at,
        ]);

        AuditLog::record('order.payment_settled', $order, 'Order payment settled', null, ['amount_paise' => $amount, 'payment_method' => $order->payment_method, 'paid_paise' => $order->paid_paise, 'due_paise' => $order->due_paise]);

        return back()->with('status', __('Payment recorded for :code.', ['code' => $order->code]));
    }

    public function refund(Request $request, int $orderId): RedirectResponse
    {
        if (! $this->current->canManage()) {
            abort(403);
        }
        $order = $this->current->restaurant()->orders()->findOrFail($orderId);
        $validated = $request->validate([
            'refund_paise' => ['required', 'integer', 'min:1', 'max:'.max(1, (int) $order->paid_paise)],
            'refund_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $refund = min((int) $validated['refund_paise'], (int) $order->paid_paise);
        $paid = max(0, (int) $order->paid_paise - $refund);
        $due = max(0, (int) $order->total_paise - $paid);
        $order->update([
            'refund_paise' => (int) ($order->refund_paise ?? 0) + $refund,
            'refund_reason' => $validated['refund_reason'] ?? $order->refund_reason,
            'refunded_at' => now(),
            'paid_paise' => $paid,
            'due_paise' => $due,
            'payment_status' => $due === 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            'settled_at' => $due === 0 ? now() : null,
        ]);

        AuditLog::record('order.refunded', $order, 'Order refund recorded', null, ['refund_paise' => $refund, 'reason' => $order->refund_reason, 'paid_paise' => $order->paid_paise, 'due_paise' => $order->due_paise]);

        return back()->with('status', __('Refund recorded for :code.', ['code' => $order->code]));
    }

    public function receipt(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items', 'restaurant', 'creator', 'branch', 'diningTable', 'waiter'])
            ->findOrFail($orderId);

        $restaurant = $order->restaurant;

        return view('admin.orders.receipt', [
            'order' => $order,
            'restaurant' => $restaurant,
        ]);
    }

    public function receiptPdf(int $orderId)
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items', 'restaurant', 'creator', 'branch', 'diningTable', 'waiter'])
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
}
