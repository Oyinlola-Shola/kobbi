<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Errors\EmailAddressAlreadyRegisteredException;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Users\Dtos\UpdateUserData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_a_profile(): void
    {
        $this->patchJson('/api/v1/users/me', ['name' => 'New name'])->assertUnauthorized();
    }

    public function test_token_user_can_update_only_their_profile_and_email_change_invalidates_verification(): void
    {
        $user = User::factory()->create(['name' => 'Original name']);
        $other = User::factory()->create();
        $password = $user->password;
        DB::table('account_credentials')->insert([
            'user_id' => $user->id, 'purpose' => 'verify_email', 'email' => $user->email,
            'token_hash' => str_repeat('a', 64), 'expires_at' => now()->addHour(),
        ]);

        $this->withToken($user->createToken('account-test')->plainTextToken)
            ->patchJson('/api/v1/users/me', ['name' => 'Updated name', 'email' => 'UPDATED@example.com'])
            ->assertOk()->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Updated name')->assertJsonPath('data.email', 'updated@example.com')
            ->assertJsonPath('data.emailVerifiedAt', null)->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'password' => $password]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => $other->name]);
        $this->assertDatabaseCount('account_credentials', 0);
    }

    public function test_name_only_update_preserves_email_and_verification(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/users/me', ['name' => 'Updated name'])->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.emailVerifiedAt', $user->email_verified_at->toIso8601String());
    }

    public function test_profile_cannot_set_roles_permissions_or_verification(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/users/me', [
            'name' => 'Unauthorized change', 'role' => 'superadmin', 'permissions' => ['*'],
            'userId' => User::factory()->create()->id, 'emailVerifiedAt' => now()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'permissions', 'userId', 'emailVerifiedAt']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name]);
    }

    public function test_duplicate_email_and_invalid_or_empty_updates_are_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/users/me', ['email' => strtoupper($other->email)])
            ->assertUnprocessable()->assertJsonPath('error.code', 'EMAIL_ADDRESS_ALREADY_REGISTERED');
        $this->patchJson('/api/v1/users/me', ['name' => [], 'email' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
        $this->patchJson('/api/v1/users/me', [])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email, 'name' => $user->name]);
    }

    public function test_database_email_conflict_is_a_domain_failure_and_rolls_back_other_changes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        try {
            $this->app->make(UserRepositoryInterface::class)->updateUser(
                $user, new UpdateUserData(name: 'Must roll back', emailAddress: $other->email),
            );
            $this->fail('The duplicate email must be rejected.');
        } catch (EmailAddressAlreadyRegisteredException) {
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
        }
    }
}
