<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['restaurant_id', 'branch_id', 'created_by', 'category', 'vendor_name', 'amount_paise', 'expense_date', 'payment_method', 'notes'])]
class Expense extends Model
{
    use BelongsToRestaurant;

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'expense_date' => 'date',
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
