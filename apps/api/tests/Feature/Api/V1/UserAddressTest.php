<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class UserAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::for('authenticated-api', fn () => Limit::none());
    }

    public function test_guest_cannot_access_address_operations(): void
    {
        $addressId = Str::uuid()->toString();
        $this->getJson('/api/v1/users/me/addresses')->assertUnauthorized();
        $this->postJson('/api/v1/users/me/addresses', $this->addressFields())->assertUnauthorized();
        $this->patchJson('/api/v1/users/me/addresses/'.$addressId, ['city' => 'Lagos'])->assertUnauthorized();
        $this->deleteJson('/api/v1/users/me/addresses/'.$addressId)->assertUnauthorized();
    }

    public function test_create_address_uses_authenticated_owner_and_normalizes_country_code(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $addressId = $this->postJson('/api/v1/users/me/addresses', [
            ...$this->addressFields(), 'countryCode' => 'ng',
        ])->assertCreated()->assertJsonPath('data.countryCode', 'NG')->json('data.id');

        $this->assertTrue(Str::isUuid($addressId));
        $this->assertDatabaseHas('user_addresses', ['id' => $addressId, 'user_id' => $user->id]);
        $this->postJson('/api/v1/users/me/addresses', [
            ...$this->addressFields(), 'userId' => User::factory()->create()->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('userId');
        $this->assertDatabaseCount('user_addresses', 1);
    }

    public function test_pagination_contains_only_own_addresses_without_duplicate_rows(): void
    {
        $user = User::factory()->create();
        $first = $this->createAddress($user);
        $second = $this->createAddress($user);
        $this->createAddress(User::factory()->create());
        Sanctum::actingAs($user);

        $page = $this->getJson('/api/v1/users/me/addresses?perPage=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.perPage', 1)->json();
        $nextCursor = $page['meta']['pagination']['nextCursor'];
        $this->assertIsString($nextCursor);
        $nextPage = $this->getJson('/api/v1/users/me/addresses?perPage=1&cursor='.urlencode($nextCursor))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.pagination.nextCursor', null)->json();
        $ids = [$page['data'][0]['id'], $nextPage['data'][0]['id']];
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $ids);
    }

    public function test_update_is_partial_and_can_clear_optional_fields(): void
    {
        $user = User::factory()->create();
        $address = $this->createAddress($user, ['address_line_2' => 'Apartment 2']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/users/me/addresses/'.$address->id, ['city' => 'Ibadan', 'addressLine2' => null])
            ->assertOk()->assertJsonPath('data.city', 'Ibadan')->assertJsonPath('data.addressLine2', null)
            ->assertJsonPath('data.addressLine1', $address->address_line_1);
        $this->assertDatabaseHas('user_addresses', ['id' => $address->id, 'city' => 'Ibadan', 'address_line_2' => null]);
    }

    public function test_other_users_addresses_are_concealed_and_cannot_be_updated_or_deleted(): void
    {
        $address = $this->createAddress(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/v1/users/me/addresses/'.$address->id, ['city' => 'Unauthorized'])->assertNotFound();
        $this->deleteJson('/api/v1/users/me/addresses/'.$address->id)->assertNotFound();
        $this->patchJson('/api/v1/users/me/addresses/'.Str::uuid(), ['city' => 'Unauthorized'])->assertNotFound();
        $this->assertDatabaseHas('user_addresses', ['id' => $address->id, 'city' => $address->city]);
        $this->getJson('/api/v1/users/me/addresses')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_delete_removes_only_own_address(): void
    {
        $user = User::factory()->create();
        $address = $this->createAddress($user);
        $other = $this->createAddress(User::factory()->create());
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/users/me/addresses/'.$address->id)->assertNoContent();
        $this->assertDatabaseMissing('user_addresses', ['id' => $address->id]);
        $this->assertDatabaseHas('user_addresses', ['id' => $other->id]);
    }

    public function test_invalid_fields_empty_updates_and_malformed_cursors_fail_validation(): void
    {
        $user = User::factory()->create();
        $address = $this->createAddress($user);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/users/me/addresses', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['recipientName', 'addressLine1', 'city', 'countryCode']);
        $this->patchJson('/api/v1/users/me/addresses/'.$address->id, [])->assertUnprocessable();
        $this->patchJson('/api/v1/users/me/addresses/'.$address->id, ['countryCode' => 'N'])
            ->assertUnprocessable()->assertJsonValidationErrors('countryCode');
        $this->getJson('/api/v1/users/me/addresses?perPage=101')->assertUnprocessable()->assertJsonValidationErrors('perPage');
        $this->getJson('/api/v1/users/me/addresses?cursor=invalid')->assertUnprocessable()->assertJsonValidationErrors('cursor');
        $cursor = rtrim(strtr(base64_encode(json_encode(['_pointsToNextItems' => []], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $this->getJson('/api/v1/users/me/addresses?cursor='.$cursor)->assertUnprocessable()->assertJsonValidationErrors('cursor');
        $this->assertDatabaseCount('user_addresses', 1);
    }

    public function test_user_deletion_does_not_leave_private_addresses_orphaned(): void
    {
        $user = User::factory()->create();
        $this->createAddress($user);
        $user->delete();

        $this->assertDatabaseCount('user_addresses', 0);
    }

    private function addressFields(): array
    {
        return ['recipientName' => 'Test recipient', 'addressLine1' => '10 Test Road', 'city' => 'Lagos', 'countryCode' => 'NG'];
    }

    private function createAddress(User $user, array $attributes = []): UserAddress
    {
        return UserAddress::query()->create([
            'user_id' => $user->id, 'recipient_name' => 'Test recipient',
            'address_line_1' => '10 Test Road', 'city' => 'Lagos', 'country_code' => 'NG', ...$attributes,
        ]);
    }
}
