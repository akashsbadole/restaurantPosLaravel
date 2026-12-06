<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['restaurant_id', 'branch_id', 'created_by', 'supplier_name', 'item_name', 'quantity', 'unit', 'total_paise', 'purchase_date', 'payment_method', 'notes'])]
class Purchase extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'total_paise' => 'integer',
            'purchase_date' => 'date',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
