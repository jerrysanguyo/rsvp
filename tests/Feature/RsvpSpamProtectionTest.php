<?php

namespace Tests\Feature;

use App\Models\RsvpLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class RsvpSpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_form_sets_a_private_device_cookie(): void
    {
        $link = RsvpLink::factory()->create();

        $response = $this->get(route('rsvp.show', $link))->assertOk();

        $response->assertCookie((string) config('rsvp_security.device_cookie'));

        $deviceCookie = collect($response->headers->getCookies())
            ->firstWhere(fn ($cookie): bool => $cookie->getName() === config('rsvp_security.device_cookie'));

        $this->assertNotNull($deviceCookie);
        $this->assertTrue($deviceCookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $deviceCookie->getSameSite()));
    }

    public function test_submissions_are_limited_to_five_per_minute_per_device(): void
    {
        config()->set('rsvp_security.limits.device_per_minute', 5);
        config()->set('rsvp_security.limits.ip_per_minute', 100);
        config()->set('rsvp_security.limits.ip_per_hour', 100);

        $link = RsvpLink::factory()->create();
        $this->get(route('rsvp.show', $link))->assertOk();

        foreach (range(1, 5) as $attempt) {
            $this->submit($link, "Guest {$attempt}")->assertCreated();
        }

        $this->submit($link, 'Guest 6')
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Too many RSVP attempts. Please wait before trying again.');

        $this->assertDatabaseCount('rsvp_responses', 5);
    }

    public function test_hourly_ip_limit_stops_repeated_submissions(): void
    {
        config()->set('rsvp_security.limits.device_per_minute', 100);
        config()->set('rsvp_security.limits.ip_per_minute', 100);
        config()->set('rsvp_security.limits.ip_per_hour', 2);

        $link = RsvpLink::factory()->create();

        $this->submit($link, 'First Guest')->assertCreated();
        $this->submit($link, 'Second Guest')->assertCreated();
        $this->submit($link, 'Third Guest')->assertTooManyRequests();

        $this->assertDatabaseCount('rsvp_responses', 2);
    }

    public function test_honeypot_rejects_bot_submissions(): void
    {
        $link = RsvpLink::factory()->create();

        $this->withHeader('X-Idempotency-Key', (string) Str::uuid())
            ->postJson(route('rsvp.store', $link), [
                'will_attend' => true,
                'participants' => [['full_name' => 'Spam Bot']],
                'company_website' => 'https://spam.example',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('participants');

        $this->assertDatabaseCount('rsvp_responses', 0);
    }

    public function test_turnstile_is_required_after_suspicious_validation_failures(): void
    {
        config()->set('rsvp_security.turnstile.enabled', true);
        config()->set('rsvp_security.turnstile.site_key', 'test-site-key');
        config()->set('rsvp_security.turnstile.secret_key', 'test-secret-key');
        config()->set('rsvp_security.turnstile.expected_hostname', 'rsvp.test');
        config()->set('rsvp_security.risk.challenge_after', 1);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'action' => 'rsvp_submit',
                'hostname' => 'rsvp.test',
            ]),
        ]);

        $link = RsvpLink::factory()->create();
        $this->get(route('rsvp.show', $link))->assertOk();

        $this->withHeader('X-Idempotency-Key', (string) Str::uuid())
            ->postJson(route('rsvp.store', $link), [
                'will_attend' => true,
                'participants' => [['full_name' => '']],
            ])
            ->assertUnprocessable();

        $this->submit($link, 'Verified Guest')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('turnstile_token');

        $this->withHeader('X-Idempotency-Key', (string) Str::uuid())
            ->postJson(route('rsvp.store', $link), [
                'will_attend' => true,
                'participants' => [['full_name' => 'Verified Guest']],
                'turnstile_token' => 'valid-turnstile-token',
            ])
            ->assertCreated();

        Http::assertSent(fn ($request): bool => $request['secret'] === 'test-secret-key'
            && $request['response'] === 'valid-turnstile-token'
            && $request['remoteip'] === '127.0.0.1');
    }

    private function submit(RsvpLink $link, string $fullName)
    {
        return $this->withHeader('X-Idempotency-Key', (string) Str::uuid())
            ->postJson(route('rsvp.store', $link), [
                'will_attend' => true,
                'participants' => [['full_name' => $fullName]],
            ]);
    }
}
