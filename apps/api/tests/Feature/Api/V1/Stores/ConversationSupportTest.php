<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Enums\PlatformRole;
use App\Models\Store;
use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ConversationSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_blocks_and_private_support_actions_are_scoped(): void
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $administrator = User::factory()->create();
        $administrator->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store',
            'slug' => 'store', 'publication_status' => 'published']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $conversation = StoreConversation::query()->create(['store_id' => $store->id, 'customer_user_id' => $buyer->id]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/conversations/$conversation->id/reports", ['reason' => 'Abuse'])->assertNotFound();
        $this->postJson("/api/v1/conversations/$conversation->id/block")->assertNotFound();
        $this->getJson('/api/v1/administration/support')->assertForbidden();
        Sanctum::actingAs($buyer);
        $this->postJson("/api/v1/conversations/$conversation->id/reports", ['reason' => 'Abuse'])->assertCreated();
        $this->assertDatabaseHas('conversation_reports', ['reporter_user_id' => $buyer->id]);
        $this->postJson("/api/v1/conversations/$conversation->id/block")->assertOk();
        $this->postJson("/api/v1/conversations/$conversation->id/messages", ['body' => 'Blocked', 'clientMessageId' => 'blocked'])
            ->assertConflict();
        $this->getJson('/api/v1/administration/support')->assertForbidden();
        Sanctum::actingAs($administrator);
        $this->putJson("/api/v1/administration/support/$conversation->id/assignment", [
            'assigneeId' => $buyer->id, 'reason' => 'Assignment',
        ])->assertForbidden();
        $this->putJson("/api/v1/administration/support/$conversation->id/assignment", [
            'assigneeId' => $administrator->id, 'reason' => 'Assignment',
        ])->assertOk();
        $this->postJson("/api/v1/administration/support/$conversation->id/escalation", ['reason' => 'Escalate'])->assertOk();
        $this->postJson("/api/v1/administration/support/$conversation->id/notes", ['reason' => 'Private note'])->assertCreated();
        $this->putJson("/api/v1/administration/support/$conversation->id/status", ['status' => 'resolved', 'reason' => 'Done'])->assertOk();
        $this->getJson('/api/v1/administration/support')->assertOk()->assertJsonPath('data.0.status', 'resolved');
        $this->assertSame(4, DB::table('conversation_support_events')->count());
        Sanctum::actingAs($buyer);
        $this->getJson("/api/v1/conversations/$conversation->id/messages")->assertOk()
            ->assertJsonMissing(['reason' => 'Private note']);
    }
}
