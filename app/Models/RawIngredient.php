<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'restaurant_id',
    'name',
    'unit',
    'quantity',
    'reorder_point',
    'cost_paise',
])]
class RawIngredient extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'reorder_point' => 'float',
            'cost_paise' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->reorder_point;
    }
}
