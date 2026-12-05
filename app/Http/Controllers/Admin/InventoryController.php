<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryStatus;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\MenuItem;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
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
            ->with(['inventory', 'category:id,name'])
            ->orderBy('name')
            ->get();

        return view('admin.inventory.index', [
            'restaurant' => $restaurant,
            'menuItems' => $menuItems,
        ]);
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        abort_unless($menuItem->restaurant_id === $restaurant->id, 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
            'reorder_point' => ['required', 'integer', 'min:0'],
            'max_stock' => ['nullable', 'integer', 'min:1'],
        ]);

        $quantity = (int) $validated['quantity'];
        $reorder = (int) $validated['reorder_point'];
        $status = $quantity <= 0 ? InventoryStatus::OutOfStock->value : ($quantity <= $reorder ? InventoryStatus::LowStock->value : InventoryStatus::InStock->value);

        Inventory::query()->updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'menu_item_id' => $menuItem->id],
            ['quantity' => $quantity, 'reorder_point' => $reorder, 'max_stock' => $validated['max_stock'] ?? 9999, 'status' => $status]
        );

        $message = __('Inventory updated for :item', ['item' => $menuItem->name]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }
}
