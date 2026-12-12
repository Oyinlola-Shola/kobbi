<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Models\User;
use App\Notifications\TransactionalMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class AccountCredentialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['account_mail.verification_url' => 'https://app.example/verify', 'account_mail.password_reset_url' => 'https://app.example/reset']);
        Mail::fake();
    }

    public function test_reset_request_does_not_disclose_account_and_token_is_hashed_single_use_and_revokes_credentials(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'old-password-123']);
        $session = app(AuthenticationSessionRepositoryInterface::class);
        $session->register($user, 'browser-session', null, null);
        $accessToken = $user->createToken('phone')->plainTextToken;
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertAccepted();
        Mail::assertNothingSent();
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'ada@example.com'])->assertAccepted();
        $token = $this->mailToken();
        $this->assertSame(hash('sha256', $token), DB::table('account_credentials')->value('token_hash'));
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->postJson('/api/v1/auth/password/reset', $payload)->assertNoContent();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertSame('argon2id', password_get_info($user->fresh()->password)['algoName']);
        $this->assertFalse($session->isActive($user, 'browser-session'));
        $this->app['auth']->forgetGuards();
        $this->withToken($accessToken)->getJson('/api/v1/users/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/password/reset', $payload)->assertUnprocessable();
    }

    public function test_reset_link_expires_and_new_link_invalidates_old_link(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $first = $this->mailToken();
        Mail::fake();
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $second = $this->mailToken();
        $payload = ['email' => $user->email, 'token' => $first, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->postJson('/api/v1/auth/password/reset', $payload)->assertUnprocessable();
        $this->travel(61)->minutes();
        $payload['token'] = $second;
        $this->postJson('/api/v1/auth/password/reset', $payload)->assertUnprocessable();
    }

    public function test_verification_is_authenticated_expiring_single_use_and_bound_to_address(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $firstToken = $user->createToken('phone')->plainTextToken;
        $otherToken = $other->createToken('phone')->plainTextToken;
        $this->postJson('/api/v1/auth/email/verification/request')->assertUnauthorized();
        $this->withToken($firstToken)->postJson('/api/v1/auth/email/verification/request')->assertAccepted();
        $token = $this->mailToken();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->postJson('/api/v1/auth/email/verification', ['token' => $token])->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->withToken($firstToken)->postJson('/api/v1/auth/email/verification', ['token' => $token])->assertNoContent();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->postJson('/api/v1/auth/email/verification', ['token' => $token])->assertUnprocessable();
    }

    public function test_password_change_checks_current_password_and_revokes_all_authentication(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);
        $session = app(AuthenticationSessionRepositoryInterface::class);
        $session->register($user, 'browser-session', null, null);
        $accessToken = $user->createToken('phone')->plainTextToken;
        $payload = ['currentPassword' => 'incorrect', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->withToken($accessToken)->postJson('/api/v1/auth/password/change', $payload)->assertUnprocessable();
        $this->assertTrue($session->isActive($user, 'browser-session'));
        $payload['currentPassword'] = 'old-password-123';
        $this->postJson('/api/v1/auth/password/change', $payload)->assertNoContent();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertSame('argon2id', password_get_info($user->fresh()->password)['algoName']);
        $this->assertFalse($session->isActive($user, 'browser-session'));
        $this->app['auth']->forgetGuards();
        $this->withToken($accessToken)->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_reset_request_is_rate_limited(): void
    {
        for ($count = 0; $count < 10; $count++) {
            $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertAccepted();
        }
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertTooManyRequests();
    }

    private function mailToken(): string
    {
        $mail = Mail::sent(TransactionalMail::class)->last();
        $this->assertNotNull($mail);
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->assertArrayHasKey('token', $parameters);

        return $parameters['token'];
    }
}
