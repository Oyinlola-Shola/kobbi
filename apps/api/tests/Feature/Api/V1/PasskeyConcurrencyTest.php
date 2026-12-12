<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class PasskeyConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_credential_removed_before_user_lock_cannot_issue_token(): void
    {
        config([
            'passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret',
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $registration = $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($registration['publicKey']),
        ])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $options = $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertOk()->json('data');
        $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
        $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
        $mock->shouldReceive('withUserLock')->once()->andReturnUsing(
            function ($lockedUser, $operation) use ($repository) {
                DB::table('passkeys')->where('user_id', $lockedUser->id)->delete();

                return $repository->withUserLock($lockedUser, $operation);
            },
        );
        $this->app->instance(AuthenticatorRepositoryInterface::class, $mock);
        $this->postJson('/api/v1/auth/passkeys/login/token', [
            'challengeId' => $options['challengeId'], 'turnstileToken' => 'test', 'deviceName' => 'Phone',
            'credential' => $authenticator->assertion($options['publicKey'], 1),
        ])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_registration_challenge_is_bound_to_the_initiating_token(): void
    {
        config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $firstToken = $user->createToken('first')->plainTextToken;
        $secondToken = $user->createToken('second')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->withToken($firstToken)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $body = ['challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey'])];
        $this->app['auth']->forgetGuards();
        $this->withToken($secondToken)->postJson('/api/v1/auth/passkeys/registration', $body)->assertUnprocessable();
        $this->assertDatabaseCount('passkeys', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($firstToken)->postJson('/api/v1/auth/passkeys/registration', $body)->assertNoContent();
    }

    public function test_malformed_client_data_is_a_validation_failure_and_consumes_challenge(): void
    {
        config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $credential = $authenticator->registration($options['publicKey']);
        $credential['response']['clientDataJSON'] = rtrim(strtr(base64_encode('{'), '+/', '-_'), '=');
        $body = ['challengeId' => $options['challengeId'], 'label' => 'Device', 'credential' => $credential];
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', $body)->assertUnprocessable();
        $this->assertDatabaseMissing('passkey_challenges', ['id' => $options['challengeId']]);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', $body)->assertUnprocessable();
    }

    public function test_registration_started_before_mfa_enrollment_cannot_finish_with_new_token(): void
    {
        config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $oldToken = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->withToken($oldToken)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $secret = $this->withToken($oldToken)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $this->withToken($oldToken)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertNoContent();
        $newToken = $user->createToken('new')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertUnprocessable();
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_browser_session_can_register_a_passkey(): void
    {
        config([
            'passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['shop.example.test'],
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $authenticator = new PasskeyAuthenticator($user->id);
        $this->withHeader('Origin', 'https://shop.example.test');
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'test',
        ])->assertOk();
        $cookie = $login->getCookie(config('session.cookie'), false);
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $registration = $this->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $this->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($registration['publicKey']),
        ])->assertNoContent();
        $this->assertDatabaseCount('passkeys', 1);
    }

    public function test_registration_rechecks_a_token_revoked_before_acquiring_user_lock(): void
    {
        config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $registration = $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
        $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
        $mock->shouldReceive('withUserLock')->once()->andReturnUsing(
            function ($lockedUser, $operation) use ($repository) {
                $lockedUser->tokens()->delete();

                return $repository->withUserLock($lockedUser, $operation);
            },
        );
        $this->app->instance(AuthenticatorRepositoryInterface::class, $mock);
        $this->withToken($token)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($registration['publicKey']),
        ])->assertUnauthorized();
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_enabling_mfa_revokes_previously_issued_passkey_token(): void
    {
        config([
            'passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret',
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $existing = $user->createToken('existing')->plainTextToken;
        $authenticator = new PasskeyAuthenticator($user->id);
        $registration = $this->withToken($existing)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $this->withToken($existing)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $registration['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($registration['publicKey']),
        ])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $options = $this->postJson('/api/v1/auth/passkeys/login/token/options')->assertOk()->json('data');
        $passkeyToken = $this->postJson('/api/v1/auth/passkeys/login/token', [
            'challengeId' => $options['challengeId'], 'turnstileToken' => 'test', 'deviceName' => 'Phone',
            'credential' => $authenticator->assertion($options['publicKey'], 1),
        ])->assertOk()->json('data.token');
        $this->app['auth']->forgetGuards();
        $secret = $this->withToken($existing)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $this->withToken($existing)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($passkeyToken)->getJson('/api/v1/users/me')->assertUnauthorized();
    }
}
