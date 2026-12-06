<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RestaurantRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class)->withPivot('role')->withTimestamps();
    }

    public function roleIn(Restaurant $restaurant): ?RestaurantRole
    {
        $role = $this->restaurants()
            ->whereKey($restaurant->id)
            ->first()
            ?->pivot
            ->role;

        return $role ? RestaurantRole::from($role) : null;
    }

    public function isMemberOf(Restaurant $restaurant): bool
    {
        return $this->restaurants()->whereKey($restaurant->id)->exists();
    }

    public function canManage(Restaurant $restaurant): bool
    {
        $role = $this->roleIn($restaurant);

        return $role !== null && in_array($role, RestaurantRole::manage(), true);
    }

    public function hasMarketingConsent(): bool
    {
        return $this->marketing_consent_at !== null && $this->marketing_opted_out_at === null;
    }
}
