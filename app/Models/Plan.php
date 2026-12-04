<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'price_paise', 'currency', 'interval', 'limits', 'is_active', 'sort_order'])]
class Plan extends Model
{
    public const FREE = 'free';

    public const PRO = 'pro';

    public const BUSINESS = 'business';

    public const SINGLE = 'single';

    protected function casts(): array
    {
        return [
            'limits' => 'array',
            'is_active' => 'boolean',
            'price_paise' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function limit(string $key): int
    {
        $value = $this->limits[$key] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    public function isUnlimited(string $key): bool
    {
        return $this->limit($key) < 0;
    }

    public function priceLabel(): string
    {
        if ($this->price_paise <= 0) {
            return __('Free');
        }

        $major = $this->price_paise / 100;

        return number_format($major, $this->price_paise % 100 === 0 ? 0 : 2).' '.$this->currency.'/'.__($this->interval);
    }
}
