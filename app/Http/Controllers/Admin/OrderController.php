<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $order->update(['status' => $next]);

        return back()->with('status', __('Order :code is now :status.', [
            'code' => $order->code,
            'status' => $next->label(),
        ]));
    }
}
