<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Notifications\OrderStatusChanged;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\QrCode;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(Request $request): View
    {
        $restaurant = $this->current->restaurant();

        $query = $restaurant->orders()->withCount('items')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        return view('admin.orders.index', [
            'restaurant' => $restaurant,
            'orders' => $query->paginate(25)->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'activeStatus' => $request->string('status'),
            'activeType' => $request->string('type'),
        ]);
    }

    public function show(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items', 'creator', 'branch'])
            ->findOrFail($orderId);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $order->status->transitions(),
        ]);
    }

    public function updateStatus(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', OrderStatus::values())],
        ]);

        $order = $this->current->restaurant()->orders()->findOrFail($orderId);
        $next = OrderStatus::from($validated['status']);

        if (! $order->status->canTransitionTo($next)) {
            return back()->with('error', __('Cannot move order from :from to :to.', [
                'from' => $order->status->label(),
                'to' => $next->label(),
            ]));
        }

        $from = $order->status;
        $order->update(['status' => $next]);

        $order->restaurant->members()
            ->where('users.id', '!=', $request->user()?->id)
            ->get()
            ->each(fn ($member) => $member->notify(new OrderStatusChanged($order, $from, $next)));

        return back()->with('status', __('Order :code is now :status.', [
            'code' => $order->code,
            'status' => $next->label(),
        ]));
    }

    public function receipt(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items', 'restaurant', 'creator', 'branch'])
            ->findOrFail($orderId);

        $restaurant = $order->restaurant;

        return view('admin.orders.receipt', [
            'order' => $order,
            'restaurant' => $restaurant,
        ]);
    }

    public function receiptPdf(int $orderId): View
    {
        $order = $this->current->restaurant()
            ->orders()
            ->with(['items', 'restaurant', 'creator', 'branch'])
            ->findOrFail($orderId);

        $restaurant = $order->restaurant;

        // Generate UPI QR code SVG
        $upiQrSvg = '';
        if ($restaurant->setting('upi_id')) {
            $upiAmount = number_format($order->total_paise / 100, 2);
            $upiQrUrl = 'upi://pay?pa='.urlencode($restaurant->setting('upi_id'))
                .'&pn='.urlencode($restaurant->setting('upi_name') ?? $restaurant->name)
                .'&am='.urlencode($upiAmount)
                .'&cu='.$order->restaurant->currency
                .'&tn='.urlencode($order->code);
            $qrCode = QrCode::format('svg')
                ->size(300)
                ->margin(2)
                ->encoding('UTF-8')
                ->output($upiQrUrl);
            $upiQrSvg = '<object data="data:image/svg+xml;base64,'.base64_encode($qrCode).'" type="image/svg+xml" alt="UPI QR Code" style="width: 100%; height: auto;"></object>';
        }

        return view('admin.orders.receipt-pdf', [
            'order' => $order,
            'restaurant' => $restaurant,
            'upiQrSvg' => $upiQrSvg,
        ]);
    }
}
