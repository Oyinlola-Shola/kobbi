<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreAppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_read_and_update_store_appearance(): void
    {
        $owner = User::factory()->create();
        $this->createStore($owner, 'Appearance Store');
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/seller/stores/appearance-store/appearance')->assertOk()
            ->assertJsonPath('data.themeTemplate', 'classic')->assertJsonPath('data.colorTheme', 'rosewater');
        $this->putJson('/api/v1/seller/stores/appearance-store/appearance', [
            'themeTemplate' => 'editorial', 'colorTheme' => 'forest',
        ])->assertOk()->assertJsonPath('data.themeTemplate', 'editorial')->assertJsonPath('data.colorTheme', 'forest');
        $this->putJson('/api/v1/seller/stores/appearance-store/appearance', [
            'themeTemplate' => 'unknown', 'colorTheme' => 'forest',
        ])->assertUnprocessable()->assertJsonValidationErrors('themeTemplate');
        $this->assertDatabaseHas('stores', [
            'slug' => 'appearance-store', 'theme_template' => 'editorial', 'color_theme' => 'forest',
        ]);
    }

    public function test_store_appearance_is_owner_only_even_for_settings_managers(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $storeId = $this->createStore($owner, 'Owner Appearance');
        DB::table('store_members')->insert([
            'id' => (string) Str::uuid(), 'store_id' => $storeId, 'user_id' => $manager->id,
            'role' => StoreMemberRole::Manager->value, 'status' => StoreMemberStatus::Active->value,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/seller/stores/owner-appearance/appearance')->assertForbidden();
        $this->putJson('/api/v1/seller/stores/owner-appearance/appearance', [
            'themeTemplate' => 'bold', 'colorTheme' => 'coral',
        ])->assertForbidden();
        $this->assertDatabaseHas('stores', ['id' => $storeId, 'theme_template' => 'classic']);
    }

    public function test_reserved_store_name_gets_a_safe_slug(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores', ['name' => 'Categories'])->assertCreated()
            ->assertJsonPath('data.slug', 'store-categories');
    }

    private function createStore(User $owner, string $name): string
    {
        Sanctum::actingAs($owner);

        return $this->postJson('/api/v1/stores', ['name' => $name])->assertCreated()->json('data.id');
    }
}
