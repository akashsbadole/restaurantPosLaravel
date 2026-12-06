<?php

namespace App\Models;

use App\Enums\InventoryStatus;
use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'restaurant_id',
    'category_id',
    'name',
    'description',
    'price_paise',
    'image_path',
    'is_available',
    'is_sold_out',
    'sort_order',
])]
class MenuItem extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'is_available' => 'boolean',
            'is_sold_out' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'menu_item_modifier_group');
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function isOrderable(): bool
    {
        return $this->is_available && ! $this->is_sold_out;
    }

    public function getStockStatusAttribute(): string
    {
        $inventory = $this->inventory;
        if (! $inventory) {
            return InventoryStatus::OutOfStock->label;
        }

        if ($inventory->quantity <= 0) {
            return InventoryStatus::OutOfStock->label;
        }

        if ($inventory->quantity <= $inventory->reorder_point) {
            return InventoryStatus::LowStock->label;
        }

        return InventoryStatus::InStock->label;
    }
}
