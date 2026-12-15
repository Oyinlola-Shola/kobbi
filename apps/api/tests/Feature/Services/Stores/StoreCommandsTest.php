<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Stores;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Services\Stores\Commands\CreateStoreCommand;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StoreCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_store_creates_a_draft_store_and_active_owner_membership(): void
    {
        $owner = User::factory()->create();

        $store = $this->app->make(CreateStoreCommand::class)->createStore(
            $owner,
            new CreateStoreData('  Ada Crafts  '),
        );

        $this->assertTrue($store->exists);
        $this->assertSame($owner->id, $store->owner_user_id);
        $this->assertSame('Ada Crafts', $store->name);
        $this->assertSame('ada-crafts', $store->slug);
        $this->assertSame(StorePublicationStatus::Draft, $store->publication_status);
        $this->assertDatabaseHas('store_members', [
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner->value,
            'status' => StoreMemberStatus::Active->value,
        ]);
        $this->assertDatabaseCount('stores', 1);
    }

    public function test_one_user_can_create_multiple_stores(): void
    {
        $owner = User::factory()->create();
        $command = $this->app->make(CreateStoreCommand::class);

        $firstStore = $command->createStore($owner, new CreateStoreData('First Store'));
        $secondStore = $command->createStore($owner, new CreateStoreData('Second Store'));

        $this->assertNotSame($firstStore->id, $secondStore->id);
        $this->assertDatabaseCount('stores', 2);
        $this->assertDatabaseCount('store_members', 2);
    }

    public function test_store_slugs_get_collision_suffixes(): void
    {
        $command = $this->app->make(CreateStoreCommand::class);
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();

        $firstStore = $command->createStore($firstOwner, new CreateStoreData('Ada Crafts'));
        $secondStore = $command->createStore($secondOwner, new CreateStoreData('Ada Crafts'));

        $this->assertSame('ada-crafts', $firstStore->slug);
        $this->assertSame('ada-crafts-2', $secondStore->slug);
        $this->assertDatabaseCount('stores', 2);
    }
}
