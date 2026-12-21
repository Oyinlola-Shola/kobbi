<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'passkeys.rp_id' => 'example.test',
            'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret',
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        RateLimiter::for('authentication', fn () => Limit::none());
    }

    public function test_registration_and_token_login_verify_signature_and_consume_challenges(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $registration = $this->registrationOptions($token);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'],
            'credential' => $authenticator->registration($registration['publicKey']),
            'label' => 'Laptop',
        ])->assertNoContent();
        $this->assertDatabaseCount('passkeys', 1);
        $this->withToken($token)->getJson('/api/v1/auth/passkeys')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.label', 'Laptop')
            ->assertJsonMissingPath('data.0.record');
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'],
            'credential' => $authenticator->registration($registration['publicKey']),
            'label' => 'Laptop',
        ])->assertUnprocessable();
        $duplicate = $this->registrationOptions($token);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $duplicate['challengeId'],
            'credential' => $authenticator->registration($duplicate['publicKey']),
            'label' => 'Same credential',
        ])->assertStatus(409)->assertApiErrorCode('REQUEST_CONFLICT');
        $this->app['auth']->forgetGuards();
        $options = $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertOk()->json('data');
        $payload = ['challengeId' => $options['challengeId'], 'deviceName' => 'Phone', 'turnstileToken' => 'test',
            'credential' => $authenticator->assertion($options['publicKey'], 1)];
        $newToken = $this->postJson('/api/v1/auth/passkeys/login/token', $payload)->assertOk()->json('data.token');
        $this->assertNotEmpty($newToken);
        $this->postJson('/api/v1/auth/passkeys/login/token', $payload)->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)->getJson('/api/v1/users/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_registration_rejects_unverified_and_wrong_origin_and_consumes_challenge(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        foreach ([[false, 'https://shop.example.test'], [true, 'https://evil.example.test']] as [$verified, $origin]) {
            $options = $this->registrationOptions($token);
            $body = ['challengeId' => $options['challengeId'], 'label' => 'Device',
                'credential' => $authenticator->registration($options['publicKey'], $verified, $origin)];
            $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', $body)->assertUnprocessable();
            $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', $body)->assertUnprocessable();
        }
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_management_is_scoped_and_expired_challenges_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $other = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->registrationOptions($token);
        $this->travel(6)->minutes();
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertUnprocessable();
        $options = $this->registrationOptions($token);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertNoContent();
        $id = DB::table('passkeys')->value('id');
        $otherToken = $other->createToken('other')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/auth/passkeys')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($otherToken)->deleteJson('/api/v1/auth/passkeys/'.$id, ['password' => 'a-strong-password'])->assertNotFound();
        $this->assertDatabaseCount('passkeys', 1);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson('/api/v1/auth/passkeys/'.$id, ['password' => 'wrong'])->assertUnprocessable();
        $this->withToken($token)->deleteJson('/api/v1/auth/passkeys/'.$id, ['password' => 'a-strong-password'])->assertNoContent();
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_registration_rejects_passwords_exceeding_the_legacy_byte_limit(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => str_repeat('a', 73),
        ])->assertUnprocessable()->assertApiValidationErrors('password');
    }

    public function test_public_options_are_rate_limited(): void
    {
        RateLimiter::for('authentication', fn () => Limit::perMinute(10)->by('passkey-test'));
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertOk();
        }
        $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertTooManyRequests()
            ->assertApiErrorCode('RATE_LIMIT_EXCEEDED')->assertJsonPath('error.retryable', true)
            ->assertHeader('Retry-After');
    }

    private function registrationOptions(string $token): array
    {
        return $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
    }
}
