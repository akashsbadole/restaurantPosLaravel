<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['menu_item_id', 'raw_ingredient_id', 'qty'])]
class RecipeItem extends Model
{
    protected function casts(): array
    {
        return [
            'qty' => 'float',
        ];
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function rawIngredient(): BelongsTo
    {
        return $this->belongsTo(RawIngredient::class);
    }
}
