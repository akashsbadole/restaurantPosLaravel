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
    'phone',
    'language',
    'email',
    'address',
    'notes',
    'loyalty_points',
    'total_spent_paise',
    'visits',
    'created_by',
])]
class Customer extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'loyalty_points' => 'integer',
            'total_spent_paise' => 'integer',
            'visits' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }
}
