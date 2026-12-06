<?php

namespace App\Models;

use App\Enums\InventoryStatus;
use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['restaurant_id', 'menu_item_id', 'quantity', 'reorder_point', 'max_stock', 'status'])]
class Inventory extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reorder_point' => 'integer',
            'max_stock' => 'integer',
            'status' => InventoryStatus::class,
        ];
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function isLowStock(): bool
    {
        return $this->quantity > 0 && $this->quantity <= $this->reorder_point;
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    public function isInStock(): bool
    {
        return $this->quantity > 0 && $this->quantity > $this->reorder_point;
    }
}
