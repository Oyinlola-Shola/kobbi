<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\TransactionalMailInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreMemberInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_uses_a_hashed_single_use_token_and_requires_verified_matching_email(): void
    {
        config(['account_mail.store_member_invitation_url' => 'https://app.example/store-invitations']);
        $token = null;
        $mail = \Mockery::mock(TransactionalMailInterface::class);
        $mail->shouldReceive('send')->once()->withArgs(static function (string $recipient, string $subject, string $message, ?string $actionUrl) use (&$token): bool {
            parse_str((string) parse_url($actionUrl, PHP_URL_FRAGMENT), $query);
            $token = $query['token'] ?? null;

            return $recipient === 'invitee@example.com' && $subject === 'You are invited to a Kobbi store';
        });
        $this->app->instance(TransactionalMailInterface::class, $mail);
        $owner = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);

        $invitationId = $this->postJson('/api/v1/stores/'.$storeId.'/members', [
            'email' => 'INVITEE@example.com',
            'role' => StoreMemberRole::InventoryManager->value,
        ])->assertAccepted()->assertJsonMissingPath('data.token')->json('data.id');
        $this->assertIsString($token);
        $this->assertDatabaseHas('store_member_invitations', [
            'id' => $invitationId,
            'email' => 'invitee@example.com',
            'token_hash' => hash('sha256', $token),
            'accepted_at' => null,
        ]);

        $invitee = User::factory()->unverified()->create(['email' => 'invitee@example.com']);
        Sanctum::actingAs($invitee);
        $this->accept($storeId, $token)->assertStatus(409);
        $invitee->forceFill(['email_verified_at' => now()])->save();
        Sanctum::actingAs($invitee);
        $this->accept($storeId, $token)->assertOk()->assertJsonPath('data.role', StoreMemberRole::InventoryManager->value);
        $this->assertDatabaseHas('store_members', [
            'store_id' => $storeId,
            'user_id' => $invitee->id,
            'status' => StoreMemberStatus::Active->value,
        ]);
        $this->accept($storeId, $token)->assertStatus(409);
    }

    public function test_invitation_role_cannot_be_owner_and_reissue_invalidates_the_previous_token(): void
    {
        config(['account_mail.store_member_invitation_url' => 'https://app.example/store-invitations']);
        $tokens = [];
        $mail = \Mockery::mock(TransactionalMailInterface::class);
        $mail->shouldReceive('send')->twice()->withArgs(static function (string $recipient, string $subject, string $message, ?string $actionUrl) use (&$tokens): bool {
            parse_str((string) parse_url($actionUrl, PHP_URL_FRAGMENT), $query);
            $tokens[] = $query['token'] ?? null;

            return true;
        });
        $this->app->instance(TransactionalMailInterface::class, $mail);
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);
        $inviteUrl = '/api/v1/stores/'.$storeId.'/members';

        $this->postJson($inviteUrl, ['email' => $invitee->email, 'role' => StoreMemberRole::Owner->value])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson($inviteUrl, ['email' => $invitee->email, 'role' => StoreMemberRole::OrderManager->value])->assertAccepted();
        $this->postJson($inviteUrl, ['email' => $invitee->email, 'role' => StoreMemberRole::OrderManager->value])->assertAccepted();
        $this->assertCount(2, $tokens);
        $this->assertDatabaseMissing('store_member_invitations', ['token_hash' => hash('sha256', $tokens[0])]);

        Sanctum::actingAs($invitee);
        $this->accept($storeId, $tokens[0])->assertStatus(409);
        $this->accept($storeId, $tokens[1])->assertOk();
        $this->assertSame(1, DB::table('store_member_invitations')->where('store_id', $storeId)->whereNotNull('accepted_at')->count());
    }

    public function test_invitation_requires_the_matching_verified_email_and_expires(): void
    {
        config(['account_mail.store_member_invitation_url' => 'https://app.example/store-invitations']);
        $token = null;
        $mail = \Mockery::mock(TransactionalMailInterface::class);
        $mail->shouldReceive('send')->once()->withArgs(static function (string $recipient, string $subject, string $message, ?string $actionUrl) use (&$token): bool {
            parse_str((string) parse_url($actionUrl, PHP_URL_FRAGMENT), $query);
            $token = $query['token'] ?? null;

            return true;
        });
        $this->app->instance(TransactionalMailInterface::class, $mail);
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/stores/'.$storeId.'/members', [
            'email' => 'different@example.com',
            'role' => StoreMemberRole::OrderManager->value,
        ])->assertAccepted();
        $this->assertIsString($token);

        Sanctum::actingAs($invitee);
        $this->accept($storeId, $token)->assertStatus(409)
            ->assertJsonPath('error.code', 'STORE_MEMBER_INVITATION_INVALID');
        DB::table('store_member_invitations')->where('token_hash', hash('sha256', $token))
            ->update(['expires_at' => now()->subSecond()]);
        $matchingUser = User::factory()->create(['email' => 'different@example.com']);
        Sanctum::actingAs($matchingUser);
        $this->accept($storeId, $token)->assertStatus(409)
            ->assertJsonPath('error.code', 'STORE_MEMBER_INVITATION_INVALID');
    }

    public function test_unconfigured_invitation_delivery_fails_without_persisting_an_invitation(): void
    {
        config(['account_mail.store_member_invitation_url' => null]);
        $owner = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores/'.$storeId.'/members', [
            'email' => 'staff@example.com',
            'role' => StoreMemberRole::OrderManager->value,
        ])->assertServiceUnavailable();
        $this->assertDatabaseCount('store_member_invitations', 0);
    }

    public function test_failed_invitation_delivery_removes_the_pending_credential(): void
    {
        config(['account_mail.store_member_invitation_url' => 'https://app.example/store-invitations']);
        $mail = \Mockery::mock(TransactionalMailInterface::class);
        $mail->shouldReceive('send')->once()->andThrow(new \RuntimeException('mail transport failure'));
        $this->app->instance(TransactionalMailInterface::class, $mail);
        $owner = User::factory()->create();
        $storeId = $this->createStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores/'.$storeId.'/members', [
            'email' => 'staff@example.com',
            'role' => StoreMemberRole::OrderManager->value,
        ])->assertServiceUnavailable();
        $this->assertDatabaseCount('store_member_invitations', 0);
    }

    private function createStore(User $owner): string
    {
        Sanctum::actingAs($owner);

        return $this->postJson('/api/v1/stores', ['name' => 'Invitation Store'])->assertCreated()->json('data.id');
    }

    private function accept(string $storeId, string $token)
    {
        return $this->postJson('/api/v1/stores/'.$storeId.'/members/invitations/accept', ['token' => $token]);
    }
}
