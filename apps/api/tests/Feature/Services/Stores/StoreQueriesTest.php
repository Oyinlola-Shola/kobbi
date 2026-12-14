<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Stores;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\StoreMember;
use App\Models\User;
use App\Services\Stores\Commands\CreateStoreCommand;
use App\Services\Stores\Dtos\CreateStoreData;
use App\Services\Stores\Queries\ListOwnedStoresQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StoreQueriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_owned_stores_returns_only_active_owner_memberships(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $command = $this->app->make(CreateStoreCommand::class);
        $ownedStore = $command->createStore($owner, new CreateStoreData('Owned Store'));
        $otherStore = $command->createStore($otherUser, new CreateStoreData('Other Store'));
        StoreMember::query()->create([
            'store_id' => $otherStore->id,
            'user_id' => $owner->id,
            'role' => StoreMemberRole::Manager,
            'status' => StoreMemberStatus::Active,
        ]);

        $stores = $this->app->make(ListOwnedStoresQuery::class)->listOwnedStores($owner);

        $this->assertCount(1, $stores);
        $this->assertTrue($ownedStore->is($stores->first()));
    }

    public function test_list_owned_stores_excludes_inactive_owner_memberships(): void
    {
        $owner = User::factory()->create();
        $store = $this->app->make(CreateStoreCommand::class)->createStore(
            $owner,
            new CreateStoreData('Inactive Owner Store'),
        );
        StoreMember::query()->where('store_id', $store->id)->update([
            'status' => StoreMemberStatus::Inactive->value,
        ]);

        $stores = $this->app->make(ListOwnedStoresQuery::class)->listOwnedStores($owner);

        $this->assertCount(0, $stores);
    }
}
