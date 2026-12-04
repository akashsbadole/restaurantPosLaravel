<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'restaurant_id',
    'branch_id',
    'code',
    'type',
    'status',
    'table_number',
    'customer_name',
    'notes',
    'subtotal_paise',
    'discount_paise',
    'tax_paise',
    'total_paise',
    'created_by',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'subtotal_paise' => 'integer',
            'discount_paise' => 'integer',
            'tax_paise' => 'integer',
            'total_paise' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [OrderStatus::Completed, OrderStatus::Cancelled], true);
    }

    public static function sole(): static
    {
        return static::latest('created_at')->first();
    }
}
