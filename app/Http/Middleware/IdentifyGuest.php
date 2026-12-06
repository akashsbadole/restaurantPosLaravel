<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class IdentifyGuest
{
    public const COOKIE = 'appixen_guest';

    public const SESSION = 'guest_id';

    public function handle(Request $request, Closure $next): Response
    {
        $guestId = $request->cookies->get(self::COOKIE);

        if (! is_string($guestId) || $guestId === '') {
            $guestId = $request->session()->get(self::SESSION);
        }

        $isNew = ! is_string($guestId) || $guestId === '';
        if ($isNew) {
            $guestId = (string) Str::uuid();
        }

        $request->attributes->set('guest_id', $guestId);
        $request->session()->put(self::SESSION, $guestId);

        $response = $next($request);

        if ($isNew) {
            $response->headers->setCookie(new Cookie(
                self::COOKIE,
                $guestId,
                now()->addYear(),
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax'),
            ));
        }

        return $response;
    }
}
