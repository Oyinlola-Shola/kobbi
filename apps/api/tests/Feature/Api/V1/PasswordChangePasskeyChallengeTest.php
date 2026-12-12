<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\TransactionalMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PasswordChangePasskeyChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_invalidates_only_own_registration_challenges(): void
    {
        config(['account_mail.password_reset_url' => 'https://app.example/reset']);
        Mail::fake();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $own = $this->challenge($user, 'registration');
        $authentication = $this->challenge($user, 'authentication');
        $foreign = $this->challenge($other, 'registration');
        $this->postJson('/api/v1/auth/password/reset/request', ['email' => $user->email])->assertAccepted();
        $mail = Mail::sent(TransactionalMail::class)->last();
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $parameters);
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email, 'token' => $parameters['token'],
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertNoContent();
        $this->assertDatabaseMissing('passkey_challenges', ['id' => $own]);
        $this->assertDatabaseHas('passkey_challenges', ['id' => $authentication]);
        $this->assertDatabaseHas('passkey_challenges', ['id' => $foreign]);
    }

    public function test_password_change_invalidates_only_own_registration_challenges(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);
        $other = User::factory()->create();
        $own = $this->challenge($user, 'registration');
        $foreign = $this->challenge($other, 'registration');
        $this->withToken($user->createToken('phone')->plainTextToken)
            ->postJson('/api/v1/auth/password/change', [
                'currentPassword' => 'old-password-123', 'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])->assertNoContent();
        $this->assertDatabaseMissing('passkey_challenges', ['id' => $own]);
        $this->assertDatabaseHas('passkey_challenges', ['id' => $foreign]);
    }

    private function challenge(User $user, string $purpose): string
    {
        $id = (string) Str::uuid();
        DB::table('passkey_challenges')->insert([
            'id' => $id, 'purpose' => $purpose, 'user_id' => $user->id, 'options' => '{}',
            'expires_at' => now()->addMinutes(10), 'created_at' => now(),
        ]);

        return $id;
    }
}
