<?php

namespace App\Models;

use App\Support\BelongsToRestaurant;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'restaurant_id', 'branch_id', 'user_id', 'auditable_type', 'auditable_id',
        'action', 'description', 'old_values', 'new_values', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(string $action, ?Model $auditable = null, ?string $description = null, ?array $old = null, ?array $new = null): self
    {
        $req = request();
        $current = app(CurrentRestaurant::class);
        $restaurantId = static::currentRestaurantId();
        $branchId = $current->branch()?->id;

        return self::query()->create([
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'user_id' => auth()->id(),
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'action' => $action,
            'description' => $description,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $req?->ip(),
        ]);
    }
}
