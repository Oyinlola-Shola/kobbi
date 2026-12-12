<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AuthenticationDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tokens_are_scoped_to_the_authenticated_user_and_can_be_revoked(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $current = $user->createToken('current')->plainTextToken;
        $otherToken = $user->createToken('other');
        $foreign = $other->createToken('foreign');
        $this->withToken($current)->getJson('/api/v1/auth/devices')->assertOk()
            ->assertJsonCount(2, 'data.tokens')->assertJsonMissing(['name' => 'foreign'])
            ->assertJsonFragment(['name' => 'current', 'current' => true]);
        $this->withToken($current)->deleteJson('/api/v1/auth/devices/tokens/'.$foreign->accessToken->id)->assertNotFound();
        $this->withToken($current)->deleteJson('/api/v1/auth/devices/tokens/'.$otherToken->accessToken->id)->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken->plainTextToken)->getJson('/api/v1/users/me')->assertUnauthorized();
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $foreign->accessToken->id]);
    }

    public function test_revoked_browser_session_cannot_access_authenticated_endpoints(): void
    {
        config(['services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['localhost:3000']]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $response = $this->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'challenge',
        ])->assertOk();
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $devices = $this->getJson('/api/v1/auth/devices')->assertOk()->json('data.sessions');
        $this->assertCount(1, $devices);
        $this->assertTrue($devices[0]['current']);
        app(AuthenticationSessionRepositoryInterface::class)->revoke($user, $devices[0]['id']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_cannot_revoke_another_users_browser_session(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $sessions = app(AuthenticationSessionRepositoryInterface::class);
        $sessions->register($other, 'foreign-session', null, null);
        $foreignId = $sessions->listSessions($other, null)[0]['id'];
        $token = $user->createToken('phone')->plainTextToken;
        $this->withToken($token)->deleteJson('/api/v1/auth/devices/sessions/'.$foreignId)->assertNotFound();
        $this->assertTrue($sessions->isActive($other, 'foreign-session'));
    }

    public function test_inactive_sessions_are_neither_listed_nor_accepted(): void
    {
        $user = User::factory()->create();
        $sessions = app(AuthenticationSessionRepositoryInterface::class);
        $sessions->register($user, 'browser-session', null, null);
        $this->assertTrue($sessions->isActive($user, 'browser-session'));
        $this->assertTrue($sessions->isActive($user, 'browser-session'));
        $this->travel((int) config('session.lifetime') + 1)->minutes();
        $this->assertFalse($sessions->isActive($user, 'browser-session'));
        $this->assertSame([], $sessions->listSessions($user, null));
    }
}
