<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_start_or_reopen_only_their_own_published_store_conversation(): void
    {
        $owner = User::factory()->create();
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Draft Store', 'slug' => 'draft-store',
            'publication_status' => 'draft',
        ]);
        $path = '/api/v1/stores/'.$store->slug.'/conversations';
        $this->postJson($path)->assertUnauthorized();
        Sanctum::actingAs($customer);
        $conversation = $this->postJson($path)->assertOk()
            ->assertJsonPath('data.kind', 'store_customer')
            ->assertJsonPath('data.participants.0.id', $customer->id)
            ->assertJsonPath('data.participants.1.id', $owner->id)->json('data.id');
        $this->postJson($path)->assertOk()->assertJsonPath('data.id', $conversation);
        $this->postJson('/api/v1/stores/draft-store/conversations')->assertNotFound();
        Sanctum::actingAs($otherCustomer);
        $otherConversation = $this->postJson($path)->assertOk()
            ->assertJsonPath('data.participants.0.id', $otherCustomer->id)->json('data.id');
        $this->assertNotSame($conversation, $otherConversation);
        $this->assertDatabaseCount('store_conversations', 2);
    }
}
