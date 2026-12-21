<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_validated_and_scoped_to_authorized_members(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/settings';
        $settings = ['name' => 'Seller', 'description' => 'Handmade bags', 'supportEmail' => 'help@example.com', 'timezone' => 'Africa/Lagos'];
        $this->patchJson($path, $settings)->assertOk()->assertJsonPath('data.timezone', 'Africa/Lagos');
        $this->getJson($path)->assertOk()->assertJsonPath('data.description', 'Handmade bags');
        $this->patchJson($path, ['name' => 'Seller', 'timezone' => 'invalid'])->assertUnprocessable();
        Sanctum::actingAs(User::factory()->create());
        $this->patchJson($path, $settings)->assertForbidden();
        $this->getJson($path)->assertForbidden();
    }
}
