<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'restaurant_id',
    'branch_id',
    'dining_table_id',
    'customer_id',
    'customer_name',
    'phone',
    'reserved_at',
    'party_size',
    'status',
    'notes',
])]
class Reservation extends Model
{
    use BelongsToRestaurant;

    public const STATUS_BOOKED = 'booked';

    public const STATUS_SEATED = 'seated';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'party_size' => 'integer',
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

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_BOOKED, self::STATUS_SEATED], true);
    }
}
