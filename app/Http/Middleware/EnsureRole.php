<?php

namespace App\Http\Middleware;

use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:owner,manager')
 */
class EnsureRole
{
    public function __construct(private CurrentRestaurant $current) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $this->current->role();

        if ($role === null || ! in_array($role->value, $roles, true)) {
            abort(403, __('You do not have permission to perform this action.'));
        }

        return $next($request);
    }
}
