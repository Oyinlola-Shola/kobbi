<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Media;

use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use App\Services\Media\Commands\CleanupExpiredMediaUploadsCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class MediaRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_remove_unattached_public_store_media(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPublicMedia($owner, $store, 'store_cover');
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->object_key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->deleteJson('/api/v1/stores/'.$store->id.'/media/'.$mediaFile->id)->assertNoContent();

        $this->assertDatabaseMissing('media_files', ['id' => $mediaFile->id]);
    }

    public function test_owner_cannot_remove_media_still_attached_as_cover(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPublicMedia($owner, $store, 'store_cover');
        $store->forceFill(['cover_media_file_id' => $mediaFile->id])->save();
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('deleteObject');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->deleteJson('/api/v1/stores/'.$store->id.'/media/'.$mediaFile->id)
            ->assertStatus(409)->assertApiErrorCode('MEDIA_STILL_ATTACHED');

        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'status' => 'uploaded']);
    }

    public function test_non_owner_cannot_remove_another_stores_media(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPublicMedia($owner, $store);
        Sanctum::actingAs(User::factory()->create());
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('deleteObject');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->deleteJson('/api/v1/stores/'.$store->id.'/media/'.$mediaFile->id)
            ->assertNotFound()->assertApiErrorCode('RESOURCE_NOT_FOUND');

        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'status' => 'uploaded']);
    }

    public function test_expired_deleting_media_removes_temporary_object_and_record(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPublicMedia($owner, $store, 'store_cover');
        $mediaFile->forceFill([
            'status' => 'deleting', 'upload_object_key' => $mediaFile->object_key.'/pending', 'expires_at' => now()->subMinute(),
        ])->save();
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->upload_object_key);
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->object_key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->assertSame(1, app(CleanupExpiredMediaUploadsCommand::class)->cleanupExpiredMediaUploads());
        $this->assertDatabaseMissing('media_files', ['id' => $mediaFile->id]);
    }

    public function test_failed_media_cleanup_keeps_retry_key_when_r2_removal_fails(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPublicMedia($owner, $store);
        $mediaFile->forceFill([
            'status' => 'failed', 'upload_object_key' => $mediaFile->object_key.'/pending', 'expires_at' => now()->subMinute(),
        ])->save();
        $failedStorage = Mockery::mock(MediaStorageInterface::class);
        $failedStorage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->upload_object_key);
        $failedStorage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->object_key)
            ->andThrow(new \RuntimeException());
        $this->app->instance(MediaStorageInterface::class, $failedStorage);

        $this->assertSame(0, app(CleanupExpiredMediaUploadsCommand::class)->cleanupExpiredMediaUploads());
        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'upload_object_key' => $mediaFile->upload_object_key]);

        $retryStorage = Mockery::mock(MediaStorageInterface::class);
        $retryStorage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->upload_object_key);
        $retryStorage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->object_key);
        $this->app->instance(MediaStorageInterface::class, $retryStorage);
        $this->assertSame(1, app(CleanupExpiredMediaUploadsCommand::class)->cleanupExpiredMediaUploads());
        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'upload_object_key' => null]);
    }

    private function createStore(User $owner): Store
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Media Store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        return $store;
    }

    private function createUploadedPublicMedia(User $owner, Store $store, string $purpose = 'product_image'): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => $purpose,
            'owner_type' => 'store', 'owner_id' => $store->id,
            'object_key' => 'stores/'.$store->id.'/'.$purpose.'/'.fake()->uuid(), 'visibility' => MediaVisibility::Public,
            'mime_type' => 'image/webp', 'expected_size' => 2048, 'actual_size' => 2048,
            'status' => 'uploaded', 'expires_at' => now()->addMinutes(10), 'uploaded_at' => now(),
        ]);
    }
}
