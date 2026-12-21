<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AuthenticatedUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected_with_json(): void
    {
        $this->getJson('/api/v1/users/me')->assertUnauthorized();
    }

    public function test_authenticated_user_receives_their_own_profile_without_secrets(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/users/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'ada@example.com')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_authenticated_api_routes_are_rate_limited(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($attempt + 1)])
                ->getJson('/api/v1/users/me')->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.100'])->getJson('/api/v1/users/me')->assertTooManyRequests();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/users/me')->assertOk();
    }
}
