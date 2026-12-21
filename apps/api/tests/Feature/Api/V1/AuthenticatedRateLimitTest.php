<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AuthenticatedRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected bool $useProductionAuthenticatedRateLimit = true;

    public function test_authenticated_requests_share_a_five_request_budget_per_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        for ($request = 0; $request < 5; $request++) {
            $this->getJson('/api/v1/users/me')->assertOk();
        }

        $this->getJson('/api/v1/users/me/preferences')->assertTooManyRequests();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/users/me')->assertOk();
    }
}
