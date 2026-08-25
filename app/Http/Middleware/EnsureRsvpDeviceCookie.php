<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureRsvpDeviceCookie
{
    public const ATTRIBUTE = 'rsvp_device_id';

    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = (string) config('rsvp_security.device_cookie');
        $deviceId = (string) $request->cookie($cookieName);
        $needsCookie = ! Str::isUuid($deviceId);

        if ($needsCookie) {
            $deviceId = (string) Str::uuid();
        }

        $request->attributes->set(self::ATTRIBUTE, $deviceId);
        $response = $next($request);

        if ($needsCookie) {
            $response->headers->setCookie(cookie(
                name: $cookieName,
                value: $deviceId,
                minutes: (int) config('rsvp_security.device_cookie_minutes'),
                path: '/',
                secure: $request->isSecure() || app()->environment('production'),
                httpOnly: true,
                sameSite: 'lax',
            ));
        }

        return $response;
    }
}
