<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Reservation;

class TableAvailability
{
    public const FREE = 'free';

    public const OCCUPIED = 'occupied';

    public const RESERVED = 'reserved';

    /**
     * Derive each table's availability from live dine-in orders and reservations.
     * Nothing is persisted, so it can never drift.
     *
     * @return array<int, array{status: string, order_id: int|null}>
     */
    public function forRestaurant(int $restaurantId): array
    {
        $activeStatuses = [
            OrderStatus::Pending,
            OrderStatus::Preparing,
            OrderStatus::Ready,
            OrderStatus::Served,
        ];

        $occupied = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where('type', OrderType::DineIn)
            ->whereIn('status', $activeStatuses)
            ->whereNotNull('dining_table_id')
            ->get(['dining_table_id', 'id'])
            ->keyBy('dining_table_id');

        $reserved = Reservation::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', [Reservation::STATUS_BOOKED, Reservation::STATUS_SEATED])
            ->whereNotNull('dining_table_id')
            ->get(['dining_table_id'])
            ->pluck('dining_table_id')
            ->unique();

        $result = [];

        foreach ($occupied as $tableId => $order) {
            $result[(int) $tableId] = ['status' => self::OCCUPIED, 'order_id' => (int) $order->id];
        }

        foreach ($reserved as $tableId) {
            if (! isset($result[(int) $tableId])) {
                $result[(int) $tableId] = ['status' => self::RESERVED, 'order_id' => null];
            }
        }

        return $result;
    }

    public function badgeClass(string $status): string
    {
        return match ($status) {
            self::OCCUPIED => 'bg-amber-100 text-amber-700',
            self::RESERVED => 'bg-indigo-100 text-indigo-700',
            default => 'bg-emerald-100 text-emerald-700',
        };
    }
}
