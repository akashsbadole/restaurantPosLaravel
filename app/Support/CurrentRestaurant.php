<?php

namespace App\Support;

use App\Enums\RestaurantRole;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\User;

/**
 * Request-scoped holder populated by the SetCurrentBranch / EnsureRestaurantMember
 * middleware. Inject into controllers that act inside a tenant.
 */
class CurrentRestaurant
{
    private ?Restaurant $restaurant = null;

    private ?Branch $branch = null;

    private ?User $user = null;

    public function setRestaurant(?Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
    }

    public function setBranch(?Branch $branch): void
    {
        $this->branch = $branch;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function restaurant(): Restaurant
    {
        if ($this->restaurant === null) {
            abort(403, 'No restaurant selected.');
        }

        return $this->restaurant;
    }

    public function branch(): ?Branch
    {
        return $this->branch;
    }

    public function user(): ?User
    {
        return $this->user;
    }

    public function role(): ?RestaurantRole
    {
        if ($this->user === null || $this->restaurant === null) {
            return null;
        }

        return $this->user->roleIn($this->restaurant);
    }

    public function hasRole(string|RestaurantRole ...$roles): bool
    {
        $role = $this->role();
        if ($role === null) {
            return false;
        }

        foreach ($roles as $candidate) {
            $candidateRole = $candidate instanceof RestaurantRole ? $candidate : RestaurantRole::tryFrom($candidate);
            if ($candidateRole !== null && $role === $candidateRole) {
                return true;
            }
        }

        return false;
    }

    public function canManage(): bool
    {
        $role = $this->role();

        return $role !== null && in_array($role, RestaurantRole::manage(), true);
    }
}
