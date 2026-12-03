<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'menu_item_id', 'name', 'unit_price_paise', 'qty', 'notes', 'line_total_paise'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'unit_price_paise' => 'integer',
            'qty' => 'integer',
            'line_total_paise' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
