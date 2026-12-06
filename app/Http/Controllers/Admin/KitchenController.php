<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        $orders = $restaurant->orders()
            ->with('items')
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::Ready])
            ->oldest('id')
            ->get()
            ->map(fn ($order) => $this->payload($order));

        return view('admin.kitchen.index', [
            'restaurant' => $restaurant,
            'orders' => $orders,
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        return response()->json([
            'orders' => $this->activeOrders()->map(fn (Order $order) => $this->payload($order))->values(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return Collection<int, Order>
     */
    private function activeOrders()
    {
        return $this->current->restaurant()
            ->orders()
            ->with('items')
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::Ready])
            ->oldest('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Order $order): array
    {
        return [
            'id' => $order->id,
            'code' => $order->code,
            'type' => $order->type->value,
            'type_label' => $order->type->label(),
            'table_number' => $order->table_number,
            'customer_name' => $order->customer_name,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'badge_class' => $order->status->badgeClass(),
            'created_at' => $order->created_at->toIso8601String(),
            'elapsed_seconds' => max(0, now()->diffInSeconds($order->created_at)),
            'is_overdue' => now()->diffInSeconds($order->created_at) >= 900,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name,
                'qty' => $item->qty,
                'notes' => $item->notes,
                'modifiers' => $item->modifiers->map(fn ($m) => $m->name)->values(),
            ])->values(),
            'next_statuses' => array_map(fn (OrderStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
                'is_cancel' => $status === OrderStatus::Cancelled,
            ], $order->status->transitions()),
        ];
    }
}
