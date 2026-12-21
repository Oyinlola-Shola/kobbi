<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_is_private_until_both_store_and_collection_are_published(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data');
        $path = '/api/v1/stores/'.$store['id'].'/collections';
        $collection = $this->postJson($path, ['name' => 'Summer'])->assertCreated()->json('data');
        $this->patchJson($path.'/'.$collection['id'], ['name' => 'Summer', 'published' => true, 'productIds' => []])
            ->assertOk();
        $this->getJson('/api/v1/collections')->assertOk()->assertJsonCount(0, 'data');
        DB::table('stores')->where('id', $store['id'])->update(['publication_status' => StorePublicationStatus::Published->value]);
        $this->getJson('/api/v1/collections')->assertOk()->assertJsonPath('data.0.slug', 'summer');
        $this->getJson('/api/v1/stores/'.$store['slug'].'/collections/summer')->assertOk()
            ->assertJsonPath('data.collection.slug', 'summer')->assertJsonCount(0, 'data.products');
        $this->deleteJson($path.'/'.$collection['id'])->assertNoContent();
    }
}
