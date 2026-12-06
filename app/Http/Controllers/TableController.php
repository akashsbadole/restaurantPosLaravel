<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Support\CurrentRestaurant;
use App\Support\TableAvailability;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(
        private CurrentRestaurant $current,
        private TableAvailability $availability,
    ) {}

    public function floor(): View
    {
        $restaurant = $this->current->restaurant();

        $tables = DiningTable::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->with('waiter:id,name')
            ->orderBy('area')
            ->orderBy('name')
            ->get();

        $availability = $this->availability->forRestaurant($restaurant->id);
        $orderIds = array_values(array_filter(array_column($availability, 'order_id')));
        $orders = $orderIds === [] ? collect() : $restaurant->orders()->whereIn('id', $orderIds)->get()->keyBy('id');

        $tables = $tables->map(function (DiningTable $table) use ($availability, $orders) {
            $state = $availability[$table->id] ?? ['status' => TableAvailability::FREE, 'order_id' => null];

            $table->availability = $state['status'];
            $table->current_order = $state['order_id'] ? ($orders[$state['order_id']] ?? null) : null;

            return $table;
        });

        return view('admin.tables.floor', [
            'restaurant' => $restaurant,
            'tables' => $tables,
        ]);
    }
}
