<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AuthenticationSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_party_session_login_profile_and_logout(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);
        $response = $this->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertOk()->assertJsonPath('data.id', $user->id);
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_first_party_login_requires_a_csrf_token_outside_tests(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        $this->app->detectEnvironment(fn () => 'production');
        Http::preventStrayRequests();
        $this->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com', 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_csrf_cookie_allows_first_party_session_login(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        $this->app->detectEnvironment(fn () => 'production');
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);

        $csrfResponse = $this->withHeader('Origin', 'http://localhost:3000')
            ->get('/sanctum/csrf-cookie')->assertNoContent();
        $csrfCookie = $csrfResponse->getCookie('XSRF-TOKEN', false);
        $sessionCookie = $csrfResponse->getCookie(config('session.cookie'), false);
        $this->assertNotNull($csrfCookie);
        $this->assertNotNull($sessionCookie);

        $this->withHeader('Origin', 'http://localhost:3000')
            ->withHeader('X-XSRF-TOKEN', urldecode($csrfCookie->getValue()))
            ->withUnencryptedCookie($csrfCookie->getName(), $csrfCookie->getValue())
            ->withUnencryptedCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
            ])->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_session_login_rejects_non_first_party_requests(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com', 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertBadRequest();
    }
}
