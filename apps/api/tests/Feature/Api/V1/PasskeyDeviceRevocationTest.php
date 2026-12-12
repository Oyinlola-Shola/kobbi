<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\LogoutCommand;
use App\Services\Authentication\Commands\RevokeDeviceCommand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class PasskeyDeviceRevocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_revocation_and_logout_run_inside_same_user_lock(): void
    {
        $user = User::factory()->create();
        $target = $user->createToken('target');
        $current = $user->createToken('current');
        $sessions = app(AuthenticationSessionRepositoryInterface::class);
        $sessions->register($user, 'browser-one', null, null);
        $sessions->register($user, 'browser-two', null, null);
        $sessionId = collect($sessions->listSessions($user, null))
            ->first(fn ($session) => $session['id'] !== null)['id'];
        $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
        $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
        $locked = false;
        $deletes = [];
        $mock->shouldReceive('withUserLock')->times(4)->andReturnUsing(
            function ($lockedUser, $operation) use ($repository, &$locked, $user) {
                $this->assertSame($user->id, $lockedUser->id);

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
        DB::listen(function ($query) use (&$locked, &$deletes): void {
            foreach (['personal_access_tokens', 'authentication_sessions'] as $table) {
                if (str_starts_with(strtolower($query->sql), 'delete from "'.$table.'"')) {
                    $deletes[] = [$table, $locked && DB::transactionLevel() > 0];
                }
            }
        });
        app(RevokeDeviceCommand::class)->revokeDevice($user, 'tokens', (string) $target->accessToken->id);
        app(RevokeDeviceCommand::class)->revokeDevice($user, 'sessions', $sessionId);
        $user->withAccessToken($current->accessToken);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);
        app(LogoutCommand::class)->logout($request);
        $sessions->register($user, 'browser-three', null, null);
        $user->withAccessToken(null);
        $mockUsers = \Mockery::mock(UserRepositoryInterface::class);
        $mockUsers->shouldReceive('revokeAuthenticationToken')->once();
        $session = $this->app['session']->driver();
        $session->setId('browser-three');
        $request = Request::create('/');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        (new LogoutCommand($mockUsers, $sessions, $mock))->logout($request);
        $this->assertCount(4, $deletes);
        $this->assertSame([
            ['personal_access_tokens', true], ['authentication_sessions', true],
            ['personal_access_tokens', true], ['authentication_sessions', true],
        ], $deletes);
    }

    public function test_explicit_revocation_invalidates_an_inflight_registration_request(): void
    {
        config(['passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test']]);
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $target = $user->createToken('target');
        $authenticator = new PasskeyAuthenticator($user->id);
        $options = $this->withToken($target->plainTextToken)->postJson('/api/v1/auth/passkeys/registration/options', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data');
        $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
        $deviceCommand = $this->app->make(RevokeDeviceCommand::class);
        $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
        $mock->shouldReceive('withUserLock')->once()->andReturnUsing(
            function ($lockedUser, $operation) use ($repository, $deviceCommand, $target) {
                $deviceCommand->revokeDevice($lockedUser, 'tokens', (string) $target->accessToken->id);

                return $repository->withUserLock($lockedUser, $operation);
            },
        );
        $this->app->instance(AuthenticatorRepositoryInterface::class, $mock);
        $this->withToken($target->plainTextToken)->postJson('/api/v1/auth/passkeys/registration', [
            'challengeId' => $options['challengeId'], 'label' => 'Device',
            'credential' => $authenticator->registration($options['publicKey']),
        ])->assertUnauthorized();
        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_session_and_logout_revocation_invalidate_inflight_registration(): void
    {
        config([
            'passkeys.rp_id' => 'example.test', 'passkeys.origins' => ['https://shop.example.test'],
            'services.turnstile.secret_key' => 'test-secret', 'sanctum.stateful' => ['shop.example.test'],
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        RateLimiter::for('authentication', fn () => Limit::none());
        $user = User::factory()->create(['password' => 'a-strong-password']);
        foreach (['logout', 'session'] as $mode) {
            $this->flushHeaders();
            $this->app['auth']->forgetGuards();
            $token = $user->createToken('phone')->plainTextToken;
            $sessionId = null;
            if ($mode === 'session') {
                $login = $this->withHeader('Origin', 'https://shop.example.test')->postJson('/api/v1/auth/login', [
                    'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'test',
                ])->assertOk();
                $cookie = $login->getCookie(config('session.cookie'), false);
                $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
                $this->app['auth']->forgetGuards();
                $sessionId = $this->getJson('/api/v1/auth/devices')->assertOk()->json('data.sessions.0.id');
            } else {
                $this->withToken($token);
            }
            $authenticator = new PasskeyAuthenticator($user->id);
            $options = $this->postJson('/api/v1/auth/passkeys/registration/options', [
                'password' => 'a-strong-password',
            ])->assertOk()->json('data');
            $repository = $this->app->make(AuthenticatorRepositoryInterface::class);
            $revoke = $this->app->make(RevokeDeviceCommand::class);
            $logout = $this->app->make(LogoutCommand::class);
            $mock = \Mockery::mock(AuthenticatorRepositoryInterface::class);
            $mock->shouldReceive('withUserLock')->once()->andReturnUsing(
                function ($lockedUser, $operation) use ($repository, $revoke, $logout, $sessionId, $mode) {
                    if ($mode === 'session') {
                        $revoke->revokeDevice($lockedUser, 'sessions', $sessionId);
                    } else {
                        $request = Request::create('/');
                        $request->setUserResolver(fn () => $lockedUser);
                        $logout->logout($request);
                    }

                    return $repository->withUserLock($lockedUser, $operation);
                },
            );
            $this->app->instance(AuthenticatorRepositoryInterface::class, $mock);
            $this->postJson('/api/v1/auth/passkeys/registration', [
                'challengeId' => $options['challengeId'], 'label' => 'Device',
                'credential' => $authenticator->registration($options['publicKey']),
            ])->assertUnauthorized();
            $this->assertDatabaseCount('passkeys', 0);
            $this->app->instance(AuthenticatorRepositoryInterface::class, $repository);
        }
    }
}
