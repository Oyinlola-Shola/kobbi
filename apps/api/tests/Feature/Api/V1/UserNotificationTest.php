<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_recipient_can_read_and_mark_a_notification(): void
    {
        $recipient = User::factory()->create();
        $id = (string) Str::uuid();
        DB::table('notifications')->insert(['id' => $id, 'user_id' => $recipient->id, 'type' => 'order',
            'data' => json_encode(['orderId' => 'example'], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson('/api/v1/notifications/'.$id)->assertNotFound();
        Sanctum::actingAs($recipient);
        $this->patchJson('/api/v1/notifications/'.$id)->assertNoContent();
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->assertDatabaseMissing('notifications', ['id' => $id, 'read_at' => null]);
    }
}
