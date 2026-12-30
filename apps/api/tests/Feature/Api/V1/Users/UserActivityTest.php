<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Users;

use App\Enums\UserActivityType;
use App\Interfaces\UserActivityRepositoryInterface;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\Users\Commands\ExpireUserActivityCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_is_private_and_expiration_preserves_recent_events(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $repository = app(UserActivityRepositoryInterface::class);
        $subject = (string) Str::uuid();
        $repository->record($user, UserActivityType::CartUpdated, $subject);
        $repository->record($other, UserActivityType::MessageSent, (string) Str::uuid());
        UserActivity::query()->create(['user_id' => $user->id, 'type' => UserActivityType::CartDeleted,
            'subject_id' => (string) Str::uuid(), 'created_at' => now()->subYears(10)]);

        $this->getJson('/api/v1/users/me/activity')->assertUnauthorized();
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/users/me/activity?perPage=0')->assertUnprocessable();
        $this->getJson('/api/v1/users/me/activity')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.actorId', $user->id);
        $this->assertSame(1, app(ExpireUserActivityCommand::class)->expireUserActivity());
        $this->getJson('/api/v1/users/me/activity')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', $subject);
    }
}
