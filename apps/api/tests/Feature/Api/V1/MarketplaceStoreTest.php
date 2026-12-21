<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MarketplaceStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_stores_are_visible(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data');
        $this->getJson('/api/v1/stores/'.$store['slug'])->assertNotFound();
        DB::table('stores')->where('id', $store['id'])->update(['publication_status' => StorePublicationStatus::Published->value]);
        $this->getJson('/api/v1/stores/'.$store['slug'])->assertOk()->assertJsonPath('data.name', 'Seller');
        $this->getJson('/api/v1/stores')->assertOk()->assertJsonCount(1, 'data');
        DB::table('stores')->where('id', $store['id'])->update(['publication_status' => StorePublicationStatus::Suspended->value]);
        $this->getJson('/api/v1/stores/'.$store['slug'])->assertNotFound();
    }
}
