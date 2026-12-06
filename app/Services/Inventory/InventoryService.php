<?php

namespace App\Services\Inventory;

use App\Enums\InventoryStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\RawIngredient;
use App\Models\RecipeItem;
use App\Models\Restaurant;

class InventoryService
{
    /**
     * Deduct finished-goods stock and (optionally) recipe ingredients for an order.
     * Must be called inside a DB transaction; uses row locks to avoid races.
     */
    public function deductForOrder(Order $order): void
    {
        $restaurantId = $order->restaurant_id;

        foreach ($order->items as $item) {
            if (! $item->menu_item_id) {
                continue;
            }

            $inventory = Inventory::query()
                ->where('restaurant_id', $restaurantId)
                ->where('menu_item_id', $item->menu_item_id)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                $newQty = max(0, (int) $inventory->quantity - (int) $item->qty);
                $inventory->update([
                    'quantity' => $newQty,
                    'status' => $this->statusFor($newQty, (int) $inventory->reorder_point),
                ]);
            }

            $this->deductRecipe($restaurantId, (int) $item->menu_item_id, (int) $item->qty);
        }
    }

    /**
     * Restore finished-goods stock and recipe ingredients for an order.
     */
    public function restoreForOrder(Order $order): void
    {
        $restaurantId = $order->restaurant_id;

        foreach ($order->items as $item) {
            if (! $item->menu_item_id) {
                continue;
            }

            $inventory = Inventory::query()
                ->where('restaurant_id', $restaurantId)
                ->where('menu_item_id', $item->menu_item_id)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                $newQty = (int) $inventory->quantity + (int) $item->qty;
                $inventory->update([
                    'quantity' => $newQty,
                    'status' => $this->statusFor($newQty, (int) $inventory->reorder_point),
                ]);
            }

            $this->restoreRecipe($restaurantId, (int) $item->menu_item_id, (int) $item->qty);
        }
    }

    private function deductRecipe(int $restaurantId, int $menuItemId, int $qty): void
    {
        if (! $this->recipeEnabled($restaurantId) || $qty <= 0) {
            return;
        }

        $recipe = RecipeItem::query()
            ->where('menu_item_id', $menuItemId)
            ->with('rawIngredient')
            ->get();

        foreach ($recipe as $line) {
            $ingredient = $line->rawIngredient;
            if (! $ingredient || $ingredient->restaurant_id !== $restaurantId) {
                continue;
            }

            $locked = RawIngredient::query()->whereKey($ingredient->id)->lockForUpdate()->first();
            if ($locked) {
                $locked->update(['quantity' => max(0, (float) $locked->quantity - (float) $line->qty * $qty)]);
            }
        }
    }

    private function restoreRecipe(int $restaurantId, int $menuItemId, int $qty): void
    {
        if (! $this->recipeEnabled($restaurantId) || $qty <= 0) {
            return;
        }

        $recipe = RecipeItem::query()
            ->where('menu_item_id', $menuItemId)
            ->with('rawIngredient')
            ->get();

        foreach ($recipe as $line) {
            $ingredient = $line->rawIngredient;
            if (! $ingredient || $ingredient->restaurant_id !== $restaurantId) {
                continue;
            }

            $locked = RawIngredient::query()->whereKey($ingredient->id)->lockForUpdate()->first();
            if ($locked) {
                $locked->update(['quantity' => (float) $locked->quantity + (float) $line->qty * $qty]);
            }
        }
    }

    private function recipeEnabled(int $restaurantId): bool
    {
        $restaurant = Restaurant::query()->find($restaurantId);

        return $restaurant !== null && $restaurant->setting('recipe_deduction_enabled') === '1';
    }

    private function statusFor(int $quantity, int $reorderPoint): InventoryStatus
    {
        if ($quantity <= 0) {
            return InventoryStatus::OutOfStock;
        }

        if ($quantity <= $reorderPoint) {
            return InventoryStatus::LowStock;
        }

        return InventoryStatus::InStock;
    }
}
