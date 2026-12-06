<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'restaurant_id',
    'plan_id',
    'status',
    'gateway',
    'gateway_subscription_id',
    'gateway_customer_id',
    'trial_ends_at',
    'current_period_ends_at',
    'canceled_at',
])]
class Subscription extends Model
{
    use BelongsToRestaurant;

    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_CANCELED = 'canceled';

    public const STATUS_EXPIRED = 'expired';

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isUsable(): bool
    {
        if ($this->status === self::STATUS_TRIALING) {
            return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
        }

        if ($this->status === self::STATUS_ACTIVE) {
            return $this->current_period_ends_at === null || $this->current_period_ends_at->isFuture();
        }

        if ($this->status === self::STATUS_PAST_DUE && $this->current_period_ends_at?->isFuture()) {
            return true;
        }

        return false;
    }

    public function isTrialing(): bool
    {
        return $this->status === self::STATUS_TRIALING
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    /**
     * Whole days remaining in the trial, or null when there is no trial end date.
     * Never negative: an elapsed trial reports 0.
     */
    public function trialDaysLeft(): ?int
    {
        if ($this->trial_ends_at === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInSeconds($this->trial_ends_at) / 86400));
    }

    /**
     * True when the trial end date has passed and no usable paid period is active.
     */
    public function isTrialExpired(): bool
    {
        return $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast()
            && ! $this->isUsable();
    }
}
