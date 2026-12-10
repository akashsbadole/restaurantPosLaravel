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
    'dining_table_id',
    'code',
    'type',
    'status',
    'table_number',
    'customer_name',
    'customer_phone',
    'notes',
    'subtotal_paise',
    'discount_paise',
    'discount_reason',
    'tax_paise',
    'tax_rate',
    'total_paise',
    'tax_regime',
    'cgst_paise',
    'sgst_paise',
    'igst_paise',
    'vat_paise',
    'payment_method',
    'payment_status',
    'paid_paise',
    'due_paise',
    'refund_paise',
    'refund_reason',
    'refunded_at',
    'settled_at',
    'cancelled_reason',
    'cancelled_at',
    'cancelled_by',
    'created_by',
    'waiter_id',
    'customer_id',
    'shift_id',
    'client_uuid',
    'guest_id',
    'whatsapp_reminded_at',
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
            'tax_rate' => 'float',
            'total_paise' => 'integer',
            'paid_paise' => 'integer',
            'due_paise' => 'integer',
            'refund_paise' => 'integer',
            'refunded_at' => 'datetime',
            'settled_at' => 'datetime',
            'whatsapp_reminded_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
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
