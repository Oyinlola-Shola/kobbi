<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.turnstile.secret_key' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => fn ($request) => match ($request['response']) {
            'unavailable' => Http::failedConnection(),
            'bad-secret' => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']]),
            default => Http::response(['success' => $request['response'] !== 'bad']),
        }]);
    }

    public function test_registration_normalizes_email_and_hashes_password(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ada', 'email' => 'ADA@example.com', 'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertCreated()->assertJsonPath('data.email', 'ada@example.com')->assertJsonMissingPath('data.password');

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('a-strong-password', $user->password));
        Http::assertSent(fn ($request) => $request['secret'] === 'test-secret' && $request['response'] === 'challenge');
    }

    public function test_invalid_challenge_and_invalid_registration_are_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', ['turnstileToken' => 'bad'])
            ->assertUnprocessable()->assertJsonValidationErrors('turnstileToken');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_multibyte_passwords_over_the_bcrypt_limit_are_rejected(): void
    {
        $password = str_repeat('é', 37);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ada', 'email' => 'ada@example.com', 'password' => $password,
            'password_confirmation' => $password, 'turnstileToken' => 'challenge',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_mobile_token_authentication_and_logout_revoke_only_current_token(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);
        $other = $user->createToken('other')->plainTextToken;
        $token = $this->postJson('/api/v1/auth/token', [
            'email' => 'ADA@example.com', 'password' => 'a-strong-password',
            'deviceName' => 'phone', 'turnstileToken' => 'challenge',
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('data.token');

        $this->withToken($token)->getJson('/api/v1/users/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/users/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/users/me')->assertOk();
    }

    public function test_cookie_login_returns_current_user_and_logout_ends_session(): void
    {
        config(['session.driver' => 'database']);
        $this->app['session']->forgetDrivers();
        User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);
        $this->withHeader('Origin', 'http://localhost:3000')->get('/sanctum/csrf-cookie')->assertNoContent();

        $loginResponse = $this->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/login', [
            'email' => 'ADA@example.com', 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ]);
        $loginResponse->assertOk()->assertJsonPath('data.email', 'ada@example.com');
        $sessionCookie = $loginResponse->getCookie(config('session.cookie'), false);
        $this->assertNotNull($sessionCookie);

        $this->withCookie(config('session.cookie'), $sessionCookie->getValue())
            ->withHeader('Origin', 'http://localhost:3000')->getJson('/api/v1/users/me')
            ->assertOk()->assertJsonPath('data.email', 'ada@example.com');
        $logoutResponse = $this->withCookie(config('session.cookie'), $sessionCookie->getValue())
            ->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/logout');
        $logoutResponse->assertNoContent();
        $expiredSessionCookie = $logoutResponse->getCookie(config('session.cookie'), false);
        $this->assertNotNull($expiredSessionCookie);
        $this->app['auth']->forgetGuards();
        $this->withCookie(config('session.cookie'), $expiredSessionCookie->getValue())
            ->withHeader('Origin', 'http://localhost:3000')->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_bad_credentials_and_missing_device_name_do_not_issue_tokens(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $this->postJson('/api/v1/auth/token', [
            'email' => $user->email, 'password' => 'incorrect', 'deviceName' => 'phone', 'turnstileToken' => 'challenge',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/auth/token', [
            'email' => $user->email, 'password' => 'incorrect', 'turnstileToken' => 'challenge',
        ])->assertUnprocessable()->assertJsonValidationErrors('deviceName');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_mobile_token_expires_after_thirty_days(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);
        $token = $this->postJson('/api/v1/auth/token', [
            'email' => $user->email, 'password' => 'a-strong-password',
            'deviceName' => 'phone', 'turnstileToken' => 'challenge',
        ])->assertOk()->json('data.token');
        $this->travel(31)->days();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_unconfigured_verification_fails_closed(): void
    {
        config(['services.turnstile.secret_key' => '']);
        $this->postJson('/api/v1/auth/register', ['turnstileToken' => 'challenge'])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_verification_provider_failure_is_reported_as_unavailable(): void
    {
        $this->postJson('/api/v1/auth/register', ['turnstileToken' => 'unavailable'])->assertStatus(503);
        $this->postJson('/api/v1/auth/register', ['turnstileToken' => 'bad-secret'])->assertStatus(503);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_email_is_not_registered_twice(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ada', 'email' => 'ADA@example.com', 'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_authentication_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/auth/token', [])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/token', [])->assertTooManyRequests();
    }
}
