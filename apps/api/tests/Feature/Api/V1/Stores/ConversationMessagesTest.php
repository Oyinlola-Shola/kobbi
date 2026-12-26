<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Broadcasting\ConversationChannel;
use Illuminate\Support\Facades\Broadcast;
use App\Models\Store;
use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Illuminate\Support\Str;

final class ConversationMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_channel_authorization_requires_current_participation(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
        Broadcast::channel('conversations.{conversationId}', ConversationChannel::class);
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $conversation = StoreConversation::query()->create(['store_id' => $store->id, 'customer_user_id' => $buyer->id]);
        $this->withoutMiddleware(ThrottleRequests::class);
        $payload = ['socket_id' => '123.456', 'channel_name' => 'private-conversations.'.$conversation->id];
        $this->postJson('/api/v1/broadcasting/auth', $payload)->assertUnauthorized();
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/broadcasting/auth', $payload)->assertOk()->assertJsonStructure(['auth']);
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/broadcasting/auth', $payload)->assertOk();
        Sanctum::actingAs($other);
        $this->postJson('/api/v1/broadcasting/auth', $payload)->assertForbidden();
    }

    public function test_only_participants_can_send_and_read_and_cursors_do_not_move_backwards(): void
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published',
        ]);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $conversation = StoreConversation::query()->create(['store_id' => $store->id, 'customer_user_id' => $buyer->id]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $clientId = (string) Str::uuid();
        $first = $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Hello store', 'clientMessageId' => $clientId])
            ->assertCreated()->json('data.id');
        $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Hello store', 'clientMessageId' => $clientId])
            ->assertCreated()->assertJsonPath('data.id', $first)->assertJsonPath('data.sequence', 1);
        $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Changed', 'clientMessageId' => $clientId])
            ->assertConflict();
        $this->getJson('/api/v1/conversations')->assertOk()->assertJsonCount(1, 'data');
        Sanctum::actingAs($owner);
        $notification = $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');
        $this->patchJson("/api/v1/notifications/$notification")->assertOk();
        $second = $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Hello buyer', 'clientMessageId' => (string) Str::uuid()])
            ->assertCreated()->json('data.id');
        $this->getJson("/api/v1/stores/$store->id/conversations")->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/v1/conversations/$conversation->id/read-cursor", ['messageId' => $second])->assertOk();
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/conversations/$conversation->id")->assertNotFound();
        $this->getJson("/api/v1/stores/$store->id/conversations")->assertNotFound();
        $this->patchJson("/api/v1/notifications/$notification")->assertNotFound();
        $this->getJson("/api/v1/conversations/$conversation->id/messages")->assertNotFound();
        $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Intrusion', 'clientMessageId' => (string) Str::uuid()])->assertNotFound();
        Sanctum::actingAs($buyer);
        $this->getJson("/api/v1/conversations/$conversation->id/messages")->assertOk()->assertJsonCount(2, 'data');
        $this->putJson("/api/v1/conversations/$conversation->id/read/$second")->assertOk();
        $this->putJson("/api/v1/conversations/$conversation->id/read/$first")
            ->assertOk()->assertJsonPath('data.messageId', $second);
    }
}
