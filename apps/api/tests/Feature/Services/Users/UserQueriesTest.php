<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Users;

use App\Models\User;
use App\Services\Users\Queries\GetUserByEmailQuery;
use App\Services\Users\Queries\GetUserQuery;
use App\Services\Users\Queries\GetUsersQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UserQueriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_user_returns_the_user_or_null(): void
    {
        $user = User::factory()->create();
        $getUserQuery = $this->app->make(GetUserQuery::class);

        $this->assertTrue($user->is($getUserQuery->getUser($user->id)));
        $this->assertNull($getUserQuery->getUser('0198f0c4-0000-7000-8000-000000000000'));
    }

    public function test_get_user_by_email_ignores_case_and_surrounding_whitespace(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $foundUser = $this->app->make(GetUserByEmailQuery::class)->getUserByEmail(' ADA@example.com ');

        $this->assertTrue($user->is($foundUser));
    }

    public function test_get_users_bounds_the_page_size(): void
    {
        User::factory()->count(3)->create();
        $getUsersQuery = $this->app->make(GetUsersQuery::class);

        $this->assertCount(1, $getUsersQuery->getUsers(0)->items());
        $this->assertCount(3, $getUsersQuery->getUsers(500)->items());
    }
}
