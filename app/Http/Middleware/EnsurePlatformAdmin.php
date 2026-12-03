<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user()?->is_platform_admin !== true) {
            abort(403, __('This area is restricted to platform administrators.'));
        }

        return $next($request);
    }
}
