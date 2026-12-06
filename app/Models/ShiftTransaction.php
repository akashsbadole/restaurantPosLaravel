<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shift_id', 'type', 'amount_paise', 'method', 'order_id', 'note', 'created_by'])]
class ShiftTransaction extends Model
{
    public const TYPE_SALE = 'sale';

    public const TYPE_PAYOUT = 'payout';

    public const TYPE_PAYIN = 'payin';

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
