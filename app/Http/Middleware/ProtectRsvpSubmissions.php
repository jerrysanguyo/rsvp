<?php

namespace App\Http\Middleware;

use App\Models\RsvpLink;
use App\Services\TurnstileService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProtectRsvpSubmissions
{
    public function __construct(private readonly TurnstileService $turnstile) {}

    public function handle(Request $request, Closure $next): Response
    {
        [$deviceRiskKey, $ipRiskKey] = $this->riskKeys($request);
        $decaySeconds = (int) config('rsvp_security.risk.decay_seconds');

        if (filled($request->input('company_website'))) {
            RateLimiter::hit($deviceRiskKey, $decaySeconds);
            RateLimiter::hit($ipRiskKey, $decaySeconds);

            throw ValidationException::withMessages([
                'participants' => 'Your RSVP could not be verified. Please refresh the page and try again.',
            ]);
        }

        $turnstileToken = (string) $request->input('turnstile_token');
        $challengeRequired = $this->turnstile->enabled() && (
            $turnstileToken !== ''
            || RateLimiter::attempts($deviceRiskKey) >= (int) config('rsvp_security.risk.challenge_after')
            || RateLimiter::attempts($ipRiskKey) >= (int) config('rsvp_security.risk.challenge_after')
        );

        if ($challengeRequired && ! $this->turnstile->verify($turnstileToken, (string) $request->ip())) {
            RateLimiter::hit($deviceRiskKey, $decaySeconds);
            RateLimiter::hit($ipRiskKey, $decaySeconds);

            throw ValidationException::withMessages([
                'turnstile_token' => 'Please complete the security check and try again.',
            ]);
        }

        try {
            $response = $next($request);
        } catch (ValidationException $exception) {
            RateLimiter::hit($deviceRiskKey, $decaySeconds);
            RateLimiter::hit($ipRiskKey, $decaySeconds);

            throw $exception;
        }

        if ($response->getStatusCode() === 422) {
            RateLimiter::hit($deviceRiskKey, $decaySeconds);
            RateLimiter::hit($ipRiskKey, $decaySeconds);
        } elseif ($response->isSuccessful()) {
            RateLimiter::clear($deviceRiskKey);
            RateLimiter::clear($ipRiskKey);
        }

        return $response;
    }

    /** @return array{string, string} */
    private function riskKeys(Request $request): array
    {
        $routeLink = $request->route('rsvpLink');
        $linkIdentifier = $routeLink instanceof RsvpLink ? $routeLink->getKey() : (string) $routeLink;
        $deviceId = (string) $request->attributes->get(EnsureRsvpDeviceCookie::ATTRIBUTE, 'missing');

        return [
            "rsvp-risk:device:{$linkIdentifier}:{$deviceId}",
            "rsvp-risk:ip:{$linkIdentifier}:{$request->ip()}",
        ];
    }
}
