<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\PlatformRole;
use App\Enums\PlatformPermission;
use App\Models\PlatformUserPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CatalogueTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_catalogue_managers_can_create_audited_taxonomy_records(): void
    {
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $administrator->forceFill(['platform_role' => PlatformRole::Admin])->save();
        Sanctum::actingAs($administrator);
        $payload = ['type' => 'brand', 'name' => 'Kobbi Living', 'reason' => 'Catalogue onboarding'];

        $this->postJson('/api/v1/administration/catalogue/taxonomy', $payload)
            ->assertForbidden()->assertApiErrorCode('PLATFORM_PERMISSION_REQUIRED');
        $this->assertDatabaseCount('brands', 0);

        $superadmin = User::factory()->create(['email_verified_at' => now()]);
        $superadmin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        PlatformUserPermission::query()->create([
            'user_id' => $administrator->id, 'granted_by_user_id' => $superadmin->id,
            'permission' => PlatformPermission::CatalogueManage->value,
        ]);
        Sanctum::actingAs($administrator);
        $this->postJson('/api/v1/administration/catalogue/taxonomy', $payload)
            ->assertCreated()->assertJsonPath('data.slug', 'kobbi-living');
        Sanctum::actingAs($superadmin);
        $parent = $this->postJson('/api/v1/administration/catalogue/taxonomy', [
            'type' => 'category', 'name' => 'Home', 'reason' => 'Catalogue onboarding',
        ])->assertCreated()->json('data');
        $child = $this->postJson('/api/v1/administration/catalogue/taxonomy', [
            'type' => 'category', 'name' => 'Lighting', 'parentId' => $parent['id'], 'reason' => 'Add category',
        ])->assertCreated()->assertJsonPath('data.parentId', $parent['id'])->json('data');
        $brand = $this->postJson('/api/v1/administration/catalogue/taxonomy', $payload)
            ->assertCreated()->assertJsonPath('data.slug', 'kobbi-living-2')->json('data');
        $attribute = $this->postJson('/api/v1/administration/catalogue/taxonomy', [
            'type' => 'attribute', 'name' => 'Material', 'reason' => 'Add product field',
        ])->assertCreated()->assertJsonPath('data.key', 'material')->json('data');

        $this->getJson('/api/v1/catalogue/categories')->assertOk()->assertJsonFragment(['id' => $parent['id']])
            ->assertJsonFragment(['id' => $child['id']]);
        $this->getJson('/api/v1/discovery/categories')->assertOk()
            ->assertJsonPath('data.0.href', '/categories/home')
            ->assertJsonPath('data.0.thumbnailUrl', null)
            ->assertJsonPath('data.0.tileColor', null)
            ->assertJsonPath('data.0.isCampaign', false)
            ->assertJsonFragment(['parentId' => $parent['id'], 'slug' => 'home'])
            ->assertJsonFragment(['id' => $child['id'], 'parentId' => $parent['id'], 'slug' => 'lighting']);
        $this->getJson('/api/v1/catalogue/brands')->assertOk()->assertJsonFragment(['id' => $brand['id']]);
        $this->getJson('/api/v1/catalogue/attributes')->assertOk()->assertJsonFragment(['id' => $attribute['id']]);
        Sanctum::actingAs($administrator);
        $this->patchJson('/api/v1/administration/catalogue/taxonomy/category/'.$parent['id'], [
            'isActive' => false, 'reason' => 'Retire category',
        ])->assertUnprocessable();
        $this->patchJson('/api/v1/administration/catalogue/taxonomy/brand/'.$brand['id'], [
            'name' => 'Kobbi Living', 'isActive' => false, 'reason' => 'Retire brand',
        ])->assertOk();
        $this->patchJson('/api/v1/administration/catalogue/taxonomy/attribute/'.$attribute['id'], [
            'isActive' => false, 'reason' => 'Retire field',
        ])->assertOk();
        $this->getJson('/api/v1/catalogue/brands')->assertJsonMissing(['id' => $brand['id']]);
        $this->getJson('/api/v1/catalogue/attributes')->assertJsonMissing(['id' => $attribute['id']]);
        $this->patchJson('/api/v1/administration/catalogue/taxonomy/category/'.$child['id'], [
            'isActive' => false, 'reason' => 'Retire child',
        ])->assertOk();
        $this->patchJson('/api/v1/administration/catalogue/taxonomy/category/'.$parent['id'], [
            'isActive' => false, 'reason' => 'Retire parent',
        ])->assertOk();
        $this->assertDatabaseCount('platform_admin_audit_logs', 9);
    }
}
