<?php

namespace App\Providers;

use App\Http\Middleware\EnsureRsvpDeviceCookie;
use App\Models\RsvpLink;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(5)
                ->by($email.'|'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many login attempts. Please wait before trying again.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('public-rsvp', function (Request $request) {
            return Limit::perMinute(120)->by('public-rsvp|'.$request->ip());
        });

        RateLimiter::for('rsvp-submit', function (Request $request) {
            $rsvpLink = $request->route('rsvpLink');
            $linkIdentifier = $rsvpLink instanceof RsvpLink ? $rsvpLink->getKey() : (string) $rsvpLink;
            $deviceIdentifier = (string) $request->attributes->get(EnsureRsvpDeviceCookie::ATTRIBUTE, 'missing');
            $response = function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Too many RSVP attempts. Please wait before trying again.',
                ], 429, $headers);
            };

            return [
                Limit::perMinute((int) config('rsvp_security.limits.device_per_minute'))
                    ->by('rsvp-submit-device|'.$linkIdentifier.'|'.$deviceIdentifier)
                    ->response($response),
                Limit::perMinute((int) config('rsvp_security.limits.ip_per_minute'))
                    ->by('rsvp-submit-ip-minute|'.$linkIdentifier.'|'.$request->ip())
                    ->response($response),
                Limit::perHour((int) config('rsvp_security.limits.ip_per_hour'))
                    ->by('rsvp-submit-ip-hour|'.$linkIdentifier.'|'.$request->ip())
                    ->response($response),
            ];
        });
    }
}
