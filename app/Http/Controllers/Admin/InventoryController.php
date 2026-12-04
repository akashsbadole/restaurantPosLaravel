<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryStatus;
use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        $menuItems = $restaurant->menuItems()
            ->with(['inventory' => fn ($q) => $q->withDefault()])
            ->get();

        return view('admin.inventory.index', [
            'restaurant' => $restaurant,
            'menuItems' => $menuItems,
        ]);
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
            'reorder_point' => ['required', 'integer', 'min:0'],
            'max_stock' => ['nullable', 'integer', 'min:1'],
        ]);

        $inventory = $menuItem->inventory()->firstOrCreate([]);
        $inventory->update([
            'quantity' => $validated['quantity'],
            'reorder_point' => $validated['reorder_point'],
            'max_stock' => $validated['max_stock'] ?? 9999,
            'status' => $this->computeStatus($inventory->quantity, $inventory->reorder_point),
        ]);

        return back()->with('status', __('Inventory updated for :item', ['item' => $menuItem->name]));
    }

    private function computeStatus(int $quantity, int $reorder_point): string
    {
        if ($quantity <= 0) {
            return InventoryStatus::OutOfStock->value;
        }

        if ($quantity <= $reorder_point) {
            return InventoryStatus::LowStock->value;
        }

        return InventoryStatus::InStock->value;
    }
}
