<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class PasswordHashMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.turnstile.secret_key' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
    }

    public function test_new_passwords_use_argon2id_with_configured_minimum_costs(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);
        $info = password_get_info($user->password);
        $this->assertSame('argon2id', $info['algoName']);
        $this->assertGreaterThanOrEqual(19456, $info['options']['memory_cost']);
        $this->assertGreaterThanOrEqual(2, $info['options']['time_cost']);
        $this->assertGreaterThanOrEqual(1, $info['options']['threads']);
    }

    public function test_successful_token_login_migrates_bcrypt_but_wrong_password_does_not(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $legacy = password_hash('a-strong-password', PASSWORD_BCRYPT, ['cost' => 4]);
        DB::table('users')->where('id', $user->id)->update(['password' => $legacy]);
        $request = ['email' => $user->email, 'password' => 'incorrect', 'deviceName' => 'phone', 'turnstileToken' => 'test'];
        $this->postJson('/api/v1/auth/token', $request)->assertUnprocessable();
        $this->assertSame($legacy, $user->fresh()->password);
        $request['password'] = 'a-strong-password';
        $this->postJson('/api/v1/auth/token', $request)->assertOk();
        $hash = $user->fresh()->password;
        $this->assertSame('argon2id', password_get_info($hash)['algoName']);
        $this->assertTrue(Hash::check('a-strong-password', $hash));
    }

    public function test_successful_browser_login_migrates_bcrypt(): void
    {
        config(['sanctum.stateful' => ['localhost:3000']]);
        $user = User::factory()->create(['email' => 'ada@example.com']);
        DB::table('users')->where('id', $user->id)
            ->update(['password' => password_hash('a-strong-password', PASSWORD_BCRYPT, ['cost' => 4])]);
        $this->withHeader('Origin', 'http://localhost:3000')->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'a-strong-password', 'turnstileToken' => 'test',
        ])->assertOk();
        $this->assertSame('argon2id', password_get_info($user->fresh()->password)['algoName']);
    }

    public function test_bcrypt_is_not_migrated_until_authenticator_challenge_succeeds(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'a-strong-password']);
        $token = $user->createToken('phone')->plainTextToken;
        $secret = $this->withToken($token)->postJson('/api/v1/auth/authenticator/setup', [
            'password' => 'a-strong-password',
        ])->assertOk()->json('data.secret');
        $totp = app(Google2FA::class);
        $this->withToken($token)->postJson('/api/v1/auth/authenticator/confirm', [
            'code' => $totp->getCurrentOtp($secret),
        ])->assertNoContent();
        $legacy = password_hash('a-strong-password', PASSWORD_BCRYPT, ['cost' => 4]);
        DB::table('users')->where('id', $user->id)->update(['password' => $legacy]);
        $this->app['auth']->forgetGuards();
        $request = ['email' => $user->email, 'password' => 'a-strong-password', 'deviceName' => 'phone', 'turnstileToken' => 'test'];
        $this->postJson('/api/v1/auth/token', $request)->assertUnprocessable();
        $this->assertSame($legacy, $user->fresh()->password);
        $request['code'] = $totp->oathTotp($secret, $totp->getTimestamp() + 1);
        $this->postJson('/api/v1/auth/token', $request)->assertOk();
        $this->assertSame('argon2id', password_get_info($user->fresh()->password)['algoName']);
    }
}
