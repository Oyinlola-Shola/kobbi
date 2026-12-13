<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_or_update_preferences(): void
    {
        $this->getJson('/api/v1/users/me/preferences')->assertUnauthorized();
        $this->patchJson('/api/v1/users/me/preferences', ['displayTheme' => 'dark'])->assertUnauthorized();
    }

    public function test_initial_preferences_read_returns_defaults_without_creating_records(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/users/me/preferences')->assertOk()->assertExactJson(['data' => [
            'language' => 'en', 'displayTheme' => 'system', 'emailNotifications' => true, 'pushNotifications' => true,
        ]]);
        $this->assertDatabaseCount('user_preferences', 0);
    }

    public function test_sparse_updates_persist_false_values_and_preserve_unsubmitted_preferences(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/users/me/preferences', ['displayTheme' => 'dark', 'emailNotifications' => false])
            ->assertOk()->assertJsonPath('data.displayTheme', 'dark')->assertJsonPath('data.emailNotifications', false)
            ->assertJsonPath('data.pushNotifications', true);
        $this->patchJson('/api/v1/users/me/preferences', ['language' => 'en-NG'])->assertOk()
            ->assertJsonPath('data.language', 'en-NG')->assertJsonPath('data.displayTheme', 'dark')
            ->assertJsonPath('data.emailNotifications', false);
        $this->getJson('/api/v1/users/me/preferences')->assertOk()->assertJsonPath('data.language', 'en-NG');
        $this->assertDatabaseCount('user_preferences', 1);
    }

    public function test_preferences_are_isolated_by_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($owner);
        $this->patchJson('/api/v1/users/me/preferences', ['displayTheme' => 'dark'])->assertOk();
        Sanctum::actingAs($other);

        $this->getJson('/api/v1/users/me/preferences')->assertOk()->assertJsonPath('data.displayTheme', 'system');
        $this->patchJson('/api/v1/users/me/preferences', ['displayTheme' => 'light', 'userId' => $owner->id])
            ->assertUnprocessable()->assertJsonValidationErrors('userId');
        $this->patchJson('/api/v1/users/me/preferences', ['displayTheme' => 'light'])->assertOk();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $owner->id, 'display_theme' => 'dark']);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $other->id, 'display_theme' => 'light']);
    }

    public function test_invalid_and_empty_preferences_updates_do_not_create_records(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/v1/users/me/preferences', [
            'language' => 'not a language', 'displayTheme' => 'sunset', 'emailNotifications' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['language', 'displayTheme', 'emailNotifications']);
        $this->patchJson('/api/v1/users/me/preferences', [])->assertUnprocessable()->assertJsonValidationErrors('fields');
        $this->assertDatabaseCount('user_preferences', 0);
    }
}
