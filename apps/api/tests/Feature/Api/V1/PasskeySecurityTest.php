<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class PasskeySecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['shop.example.test'],
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        RateLimiter::for('authentication', fn () => Limit::none());
    }

    public function test_authentication_rejects_missing_user_verification_bad_origin_signature_and_counter(): void
    {
        [$user, $authenticator] = $this->registeredPasskey();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        foreach (['unverified', 'origin', 'signature', 'challenge', 'user'] as $fault) {
            $options = $this->loginOptions();
            $signedOptions = $options['publicKey'];
            if ($fault === 'challenge') {
                $signedOptions['challenge'] = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            }
            $credential = $authenticator->assertion(
                $signedOptions, 1, $fault !== 'unverified',
                $fault === 'origin' ? 'https://evil.example.test' : 'https://shop.example.test',
            );
            if ($fault === 'signature') {
                $other = new PasskeyAuthenticator($user->id);
                $credential['response']['signature'] = $other->assertion($options['publicKey'], 1)['response']['signature'];
            }
            if ($fault === 'user') {
                $credential['response']['userHandle'] = rtrim(strtr(base64_encode('another-user'), '+/', '-_'), '=');
            }
            $this->login($options, $credential)->assertUnprocessable();
            $this->login($options, $credential)->assertUnprocessable();
        }

        $options = $this->loginOptions();
        $this->login($options, $authenticator->assertion($options['publicKey'], 2))->assertOk();
        $options = $this->loginOptions();
        $this->login($options, $authenticator->assertion($options['publicKey'], 2))->assertUnprocessable();
    }

    public function test_insecure_or_unconfigured_relying_party_is_rejected(): void
    {
        foreach ([
            ['passkeys.rp_id' => null],
            ['passkeys.origins' => ['http://shop.example.test']],
            ['passkeys.origins' => ['https://evil.test']],
            ['passkeys.origins' => ['https://user@shop.example.test']],
        ] as $invalid) {
            config($invalid);
            $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertServiceUnavailable()
                ->assertApiErrorCode('SERVICE_UNAVAILABLE')->assertJsonPath('error.retryable', true);
            config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        }
    }

    public function test_session_and_token_are_issued_inside_authenticator_user_lock(): void
    {
        [$user, $authenticator] = $this->registeredPasskey();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
        $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
        $locked = false;
        $issued = [];
        $mock->shouldReceive('withUserLock')->twice()->andReturnUsing(
            function ($lockedUser, $operation) use ($repository, &$locked) {
                return $repository->withUserLock($lockedUser, function () use ($operation, &$locked) {
                    $locked = true;
                    try {
                        return $operation();
                    } finally {
                        $locked = false;
                    }
                });
            },
        );
        $this->app->instance(AuthenticatorRepositoryInterface::class, $mock);
        DB::listen(function ($query) use (&$locked, &$issued): void {
            foreach (['personal_access_tokens', 'authentication_sessions'] as $table) {
                if (str_starts_with(strtolower($query->sql), 'insert into "'.$table.'"')) {
                    $issued[$table] = $locked && DB::transactionLevel() > 0;
                }
            }
        });
        $options = $this->loginOptions();
        $this->login($options, $authenticator->assertion($options['publicKey'], 1))->assertOk();
        $this->withHeader('Origin', 'https://shop.example.test');
        $response = $this->postJson('/api/v1/auth/passkeys/login/session/options')->assertOk();
        $options = $response->json('data');
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->postJson('/api/v1/auth/passkeys/login/session', [
            'challengeId' => $options['challengeId'], 'turnstileToken' => 'test',
            'credential' => $authenticator->assertion($options['publicKey'], 2),
        ])->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->assertSame(['personal_access_tokens' => true, 'authentication_sessions' => true], $issued);
    }

    public function test_passkey_enrollment_requires_totp_and_unverified_assertion_cannot_bypass_enabled_mfa(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $totp = app(Google2FA::class);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => $totp->getCurrentOtp($secret),
        ])->assertNoContent();
        $token = $user->createToken('fresh')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertUnprocessable()->assertApiValidationErrors('code');
        $code = $totp->oathTotp($secret, $totp->getTimestamp() + 1);
        $options = $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password', 'code' => $code,
        ])->assertOk()->json('data');
        $authenticator = new PasskeyAuthenticator($user->id);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $options = $this->loginOptions();
        $this->login($options, $authenticator->assertion($options['publicKey'], 1, false))->assertUnprocessable();
        $options = $this->loginOptions();
        $this->login($options, $authenticator->assertion($options['publicKey'], 1))->assertOk();
        $this->assertNotNull(DB::table('authenticator_secrets')->where('user_id', $user->id)->value('confirmed_at'));
    }

    public function test_first_party_session_is_registered_and_cannot_use_token_challenge(): void
    {
        [$user, $authenticator] = $this->registeredPasskey();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $tokenOptions = $this->loginOptions();
        $this->withHeader('Origin', 'https://shop.example.test');
        $this->postJson('/api/v1/auth/passkeys/login/session', [
            'challengeId' => $tokenOptions['challengeId'], 'turnstileToken' => 'test',
            'credential' => $authenticator->assertion($tokenOptions['publicKey'], 1),
        ])->assertUnprocessable();
        $response = $this->postJson('/api/v1/auth/passkeys/login/session/options')->assertOk();
        $options = $response->json('data');
        $cookie = $response->getCookie(config('session.cookie'), false);
        $otherSession = $this->postJson('/api/v1/auth/passkeys/login/session/options')->assertOk();
        $otherCookie = $otherSession->getCookie(config('session.cookie'), false);
        $this->withCredentials()->withUnencryptedCookie($otherCookie->getName(), $otherCookie->getValue());
        $this->postJson('/api/v1/auth/passkeys/login/session', [
            'challengeId' => $options['challengeId'], 'turnstileToken' => 'test',
            'credential' => $authenticator->assertion($options['publicKey'], 1),
        ])->assertUnprocessable();
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $response = $this->postJson('/api/v1/auth/passkeys/login/session', [
            'challengeId' => $options['challengeId'], 'turnstileToken' => 'test',
            'credential' => $authenticator->assertion($options['publicKey'], 1),
        ])->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->assertDatabaseHas('authentication_sessions', ['user_id' => $user->id]);
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    private function registeredPasskey(): array
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertNoContent();

        return [$user, $authenticator];
    }

    private function loginOptions(): array
    {
        return $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertOk()->json('data');
    }

    private function login(array $options, array $credential): TestResponse
    {
        return $this->postJson('/api/v1/auth/passkeys/login/token', [
            'challengeId' => $options['challengeId'], 'credential' => $credential,
            'deviceName' => 'Phone', 'turnstileToken' => 'test',
        ]);
    }
}
