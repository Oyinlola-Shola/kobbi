<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\TransactionalMailInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Jobs\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\TransactionalMail;
use App\Services\Users\Dtos\UpdateUserData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use RuntimeException;
use Tests\TestCase;

final class AccountCredentialSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_requests_queue_the_same_encrypted_job_for_known_and_unknown_accounts(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $known = $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $unknown = $this->postJson('/api/v1/auth/password/reset/request', ['email' => 'unknown@example.com'])->assertAccepted();
        $this->assertSame($known->getContent(), $unknown->getContent());
        Queue::assertPushed(SendPasswordResetLink::class, 2);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldBeEncrypted::class, new SendPasswordResetLink('unknown@example.com'));
        $this->assertDatabaseCount('account_credentials', 0);
    }

    public function test_reset_job_payload_encrypts_the_email_address(): void
    {
        $queue = Queue::connection('sync');
        $method = new \ReflectionMethod($queue, 'createPayload');
        $payload = $method->invoke($queue, new SendPasswordResetLink('buyer@example.com'), 'default');
        $this->assertStringNotContainsString('buyer@example.com', $payload);
        $command = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'];
        $this->assertStringContainsString('buyer@example.com', Crypt::decrypt($command));
    }

    public function test_email_change_invalidates_links_even_if_address_is_restored(): void
    {
        config(['account_mail.verification_url' => 'https://app.example/verify']);
        Mail::fake();
        $user = User::factory()->unverified()->create(['email' => 'first@example.com']);
        $bearer = $user->createToken('phone')->plainTextToken;
        $this->withToken($bearer)->postJson('/api/v1/auth/email/verification/request')->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $users = app(UserRepositoryInterface::class);
        $user = $users->updateUser($user, new UpdateUserData(emailAddress: 'second@example.com'));
        $users->updateUser($user, new UpdateUserData(emailAddress: 'first@example.com'));
        $this->assertDatabaseCount('account_credentials', 0);
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/email/verification', ['token' => $parameters['token']])->assertUnprocessable();
    }

    public function test_verification_link_expires(): void
    {
        config(['account_mail.verification_url' => 'https://app.example/verify']);
        Mail::fake();
        $user = User::factory()->unverified()->create();
        $this->withToken($user->createToken('phone')->plainTextToken)
            ->postJson('/api/v1/auth/email/verification/request')->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/email/verification', ['token' => $parameters['token']])->assertUnprocessable();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_reset_preserves_confirmed_authenticator_and_passkeys_without_signing_in(): void
    {
        config(['account_mail.password_reset_url' => 'https://app.example/reset']);
        Mail::fake();
        $user = User::factory()->create();
        DB::table('authenticator_secrets')->insert([
            'user_id' => $user->id, 'encrypted_secret' => 'encrypted', 'confirmed_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('passkeys')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $user->id,
            'credential_id' => str_repeat('a', 64), 'record' => '{}', 'label' => 'phone',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email, 'token' => $parameters['token'],
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertDatabaseHas('authenticator_secrets', ['user_id' => $user->id, 'encrypted_secret' => 'encrypted']);
        $this->assertNotNull(DB::table('authenticator_secrets')->where('user_id', $user->id)->value('confirmed_at'));
        $this->assertDatabaseHas('passkeys', ['user_id' => $user->id, 'credential_id' => str_repeat('a', 64)]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_reset_discards_only_pending_authenticator_setup(): void
    {
        config(['account_mail.password_reset_url' => 'https://app.example/reset']);
        Mail::fake();
        $user = User::factory()->create();
        DB::table('authenticator_secrets')->insert([
            'user_id' => $user->id, 'encrypted_secret' => 'pending', 'confirmed_at' => null,
            'setup_expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email, 'token' => $parameters['token'],
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertDatabaseMissing('authenticator_secrets', ['user_id' => $user->id]);
    }

    public function test_password_change_discards_pending_authenticator_setup(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);
        DB::table('authenticator_secrets')->insert([
            'user_id' => $user->id, 'encrypted_secret' => 'pending', 'confirmed_at' => null,
            'setup_expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->withToken($user->createToken('phone')->plainTextToken)->postJson('/api/v1/auth/password/change', [
            'currentPassword' => 'old-password-123', 'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertDatabaseMissing('authenticator_secrets', ['user_id' => $user->id]);
    }

    public function test_password_change_accepts_existing_bcrypt_hash(): void
    {
        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update([
            'password' => password_hash('old-password-123', PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
        $this->withToken($user->createToken('phone')->plainTextToken)->postJson('/api/v1/auth/password/change', [
            'currentPassword' => 'old-password-123', 'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertSame('argon2id', password_get_info($user->fresh()->password)['algoName']);
    }

    public function test_logging_mail_transport_is_rejected(): void
    {
        config(['mail.default' => 'log']);
        $this->expectException(RuntimeException::class);
        app(TransactionalMailInterface::class)->send('buyer@example.com', 'Subject', 'Message', 'https://example.com/#email=buyer%40example.com&token=secret');
    }

    public function test_real_array_transport_renders_the_transactional_mail(): void
    {
        config(['mail.default' => 'array']);
        app(TransactionalMailInterface::class)->send('buyer@example.com', 'Subject', 'Message', 'https://example.com/#email=buyer%40example.com&token=secret');
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $content = $messages->first()->getOriginalMessage()->toString();
        $this->assertStringContainsString('buyer@example.com', $content);
        $this->assertStringContainsString('https://example.com/#email=buyer%40example.com&token=secret', $messages->first()->getOriginalMessage()->getTextBody());
    }

    public function test_password_reset_revokes_an_existing_first_party_session(): void
    {
        config([
            'sanctum.stateful' => ['localhost:3000'],
            'account_mail.password_reset_url' => 'https://app.example/reset',
        ]);
        Mail::fake();
        $user = User::factory()->create(['password' => 'old-password-123']);
        Route::middleware(EnsureFrontendRequestsAreStateful::class)->post('/test/account-session', function (Request $request) use ($user) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            app(AuthenticationSessionRepositoryInterface::class)->register($user, $request->session()->getId(), null, null);

            return response()->noContent();
        });
        $response = $this->withHeader('Origin', 'http://localhost:3000')->postJson('/test/account-session')->assertNoContent();
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertOk();
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email, 'token' => $parameters['token'],
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertSame(0, DB::table('authentication_sessions')->where('user_id', $user->id)->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
    }
}
