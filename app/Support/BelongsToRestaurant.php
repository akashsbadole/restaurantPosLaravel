<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared-schema multi-tenancy guard.
 *
 * Scopes every query on the model to the current restaurant and auto-fills
 * `restaurant_id` on create. When no restaurant is resolved (console, queue,
 * platform admin, guest ordering) the scope is a no-op, so those flows keep
 * working and rely on their own explicit `restaurant_id` filtering.
 */
trait BelongsToRestaurant
{
    public static function bootBelongsToRestaurant(): void
    {
        static::addGlobalScope('restaurant', function (Builder $builder): void {
            $restaurantId = static::currentRestaurantId();

            if ($restaurantId !== null) {
                $builder->where($builder->getModel()->getTable().'.restaurant_id', $restaurantId);
            }
        });

        static::creating(function (Model $model): void {
            if ($model->getAttributeValue('restaurant_id') === null) {
                $restaurantId = static::currentRestaurantId();

                if ($restaurantId !== null) {
                    $model->setAttribute('restaurant_id', $restaurantId);
                }
            }
        });
    }

    /**
     * The current tenant id, or null when no restaurant is resolved for this request.
     */
    public static function currentRestaurantId(): ?int
    {
        $restaurant = rescue(
            fn (): Restaurant => app(CurrentRestaurant::class)->restaurant(),
            null,
            report: false,
        );

        return $restaurant?->id;
    }

    /**
     * Query that ignores the tenant scope (platform admin, cross-tenant reports).
     */
    public static function withoutRestaurantScope(): Builder
    {
        return static::withoutGlobalScope('restaurant');
    }
}
