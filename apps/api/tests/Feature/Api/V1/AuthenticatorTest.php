<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class AuthenticatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticator_protects_mobile_login_and_rejects_replayed_codes(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $setup = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('data');
        $this->assertStringStartsWith('otpauth://totp/', $setup['uri']);
        $this->assertNotSame($setup['secret'], DB::table('authenticator_secrets')->value('encrypted_secret'));
        $totp = app(Google2FA::class);
        $code = $totp->getCurrentOtp($setup['secret']);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', ['code' => $code])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/users/me')->assertUnauthorized();
        $login = ['email' => $user->email, 'password' => 'a-strong-password', 'deviceName' => 'phone', 'turnstileToken' => 'test'];
        $this->postJson('/api/v1/auth/token', $login)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/auth/token', $login + ['code' => $code])->assertUnprocessable();
        $nextCode = $totp->oathTotp($setup['secret'], $totp->getTimestamp() + 1);
        $newToken = $this->postJson('/api/v1/auth/token', $login + ['code' => $nextCode])->assertOk()->json('data.token');
        $this->postJson('/api/v1/auth/token', $login + ['code' => $nextCode])->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)->getJson('/api/v1/users/me')->assertOk();
    }

    public function test_setup_requires_current_password_and_valid_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', ['password' => 'incorrect'])
            ->assertUnprocessable();
        $this->assertDatabaseCount('authenticator_secrets', 0);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', ['password' => 'a-strong-password'])->assertOk();
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', ['code' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseHas('authenticator_secrets', ['user_id' => $user->id, 'confirmed_at' => null]);
    }

    public function test_confirm_expired_setup_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $this->travel(11)->minutes();
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertUnprocessable();
        $this->assertDatabaseHas('authenticator_secrets', ['user_id' => $user->id, 'confirmed_at' => null]);
    }

    public function test_enabled_authenticator_setup_returns_reusable_conflict_error(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $totp = app(Google2FA::class);
        $code = $totp->getCurrentOtp($secret);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', ['code' => $code])->assertNoContent();
        $nextCode = $totp->oathTotp($secret, $totp->getTimestamp() + 1);
        $newToken = $this->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'a-strong-password',
            'deviceName' => 'phone',
            'turnstileToken' => 'test',
            'code' => $nextCode,
        ])->assertOk()->json('data.token');

        $this->withToken($newToken)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertStatus(409)->assertJsonPath('error.code', 'AUTHENTICATOR_ALREADY_ENABLED');
    }

    public function test_disable_requires_password_and_fresh_code_and_revokes_tokens(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $totp = app(Google2FA::class);
        $other = User::factory()->create();
        $passkeys = app(PasskeyRepositoryInterface::class);
        $pending = $passkeys->createChallenge('registration', $user->id, '{}');
        $foreign = $passkeys->createChallenge('registration', $other->id, '{}');
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => $totp->getCurrentOtp($secret),
        ])->assertNoContent();
        $this->assertDatabaseMissing('passkey_challenges', ['id' => $pending]);
        $this->assertDatabaseHas('passkey_challenges', ['id' => $foreign]);
        $token = $user->createToken('new-phone')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $code = $totp->oathTotp($secret, $totp->getTimestamp() + 1);
        $pending = $passkeys->createChallenge('registration', $user->id, '{}');
        $this->withToken($token)->deleteJson('/api/v1/auth/authenticator', [
            'password' => 'incorrect', 'code' => $code,
        ])->assertUnprocessable();
        $this->withToken($token)->deleteJson('/api/v1/auth/authenticator', [
            'password' => 'a-strong-password', 'code' => $code,
        ])->assertNoContent();
        $this->assertDatabaseMissing('authenticator_secrets', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('passkey_challenges', ['id' => $pending]);
        $this->assertDatabaseHas('passkey_challenges', ['id' => $foreign]);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_web_session_login_requires_the_authenticator_code(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $totp = app(Google2FA::class);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => $totp->getCurrentOtp($secret),
        ])->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Origin', 'http://localhost:3000');
        $login = ['email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'test'];
        $this->postJson('/api/v1/auth/login', $login)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/auth/login', $login + [
            'code' => $totp->oathTotp($secret, $totp->getTimestamp() + 1),
        ])->assertOk()->assertJsonPath('data.id', $user->id);
    }
}
