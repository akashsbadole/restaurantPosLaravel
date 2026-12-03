<?php

namespace App\Http\Middleware;

use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantMember
{
    public function __construct(private CurrentRestaurant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        $restaurantId = $request->session()->get('current_restaurant_id');
        $restaurant = $restaurantId !== null
            ? $user->restaurants()->whereKey($restaurantId)->first()
            : null;

        if ($restaurant === null) {
            $restaurant = $user->restaurants()->first();

            if ($restaurant === null) {
                return redirect()->route('profile.edit')
                    ->with('error', __('You do not belong to a restaurant yet. Register one or ask an owner to invite you.'));
            }

            $request->session()->put('current_restaurant_id', $restaurant->id);
        }

        if (! $restaurant->isActive()) {
            return redirect()->route('profile.edit')
                ->with('error', __('Your restaurant is suspended. Please contact support.'));
        }

        $this->current->setUser($user);
        $this->current->setRestaurant($restaurant);

        return $next($request);
    }
}
