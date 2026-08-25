<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TurnstileService
{
    public function enabled(): bool
    {
        return (bool) config('rsvp_security.turnstile.enabled')
            && filled(config('rsvp_security.turnstile.site_key'))
            && filled(config('rsvp_security.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        return $this->enabled() ? (string) config('rsvp_security.turnstile.site_key') : null;
    }

    public function verify(string $token, string $ipAddress): bool
    {
        if (! $this->enabled() || $token === '' || mb_strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(5)
                ->post((string) config('rsvp_security.turnstile.endpoint'), [
                    'secret' => config('rsvp_security.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ipAddress,
                    'idempotency_key' => (string) Str::uuid(),
                ]);
        } catch (ConnectionException) {
            return false;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            return false;
        }

        if ((string) $response->json('action') !== 'rsvp_submit') {
            return false;
        }

        $expectedHostname = (string) config('rsvp_security.turnstile.expected_hostname');

        return $expectedHostname === '' || hash_equals($expectedHostname, (string) $response->json('hostname'));
    }
}
