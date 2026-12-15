<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Media;

use App\Dtos\MediaStorage\SignedUploadUrl;
use App\Dtos\MediaStorage\StoredObjectMetadata;
use App\Enums\MediaVisibility;
use App\Enums\MediaFileStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use App\Services\Media\Commands\CompleteMediaUploadCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_active_store_owner_can_request_store_media_uploads(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        Sanctum::actingAs(User::factory()->create());
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('createSignedUploadUrl');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->postJson('/api/v1/media/uploads', $this->uploadPayload($store->id))
            ->assertNotFound();
        $this->assertDatabaseCount('media_files', 0);
    }

    public function test_upload_request_returns_a_signed_url_and_persists_server_owned_key(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedUploadUrl')
            ->once()
            ->with(MediaVisibility::Public, Mockery::type('string'), 'image/webp', 2048, Mockery::type(\DateTimeImmutable::class))
            ->andReturn(new SignedUploadUrl('https://upload.test/signed', ['Content-Type' => 'image/webp'], now()->addMinutes(10)->toDateTimeImmutable()));
        $this->app->instance(MediaStorageInterface::class, $storage);

        $response = $this->postJson('/api/v1/media/uploads', $this->uploadPayload($store->id))->assertCreated();
        $mediaFile = MediaFile::query()->findOrFail($response->json('mediaFileId'));

        $this->assertSame(MediaFileStatus::Pending, $mediaFile->status);
        $this->assertSame(MediaVisibility::Public, $mediaFile->visibility);
        $this->assertStringStartsWith('stores/'.$store->id.'/store_cover/', $mediaFile->object_key);
        $response->assertJsonPath('uploadUrl', 'https://upload.test/signed');
    }

    public function test_completion_rejects_mismatched_objects_and_deletes_them(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createPendingCover($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getObjectMetadata')->once()->andReturn(new StoredObjectMetadata($mediaFile->upload_object_key, 99, 'image/webp'));
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->upload_object_key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->postJson('/api/v1/media/uploads/'.$mediaFile->id.'/completion')
            ->assertUnprocessable()->assertJsonValidationErrors('upload');
        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'status' => 'failed']);
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'cover_media_file_id' => null]);
    }

    public function test_completion_rejects_a_mismatched_mime_type_and_does_not_attach_the_cover(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createPendingCover($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getObjectMetadata')->once()->andReturn(
            new StoredObjectMetadata($mediaFile->upload_object_key, 2048, 'application/pdf'),
        );
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, $mediaFile->upload_object_key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->postJson('/api/v1/media/uploads/'.$mediaFile->id.'/completion')
            ->assertUnprocessable()->assertJsonValidationErrors('upload');
        $this->assertDatabaseHas('media_files', ['id' => $mediaFile->id, 'status' => 'failed']);
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'cover_media_file_id' => null]);
    }

    public function test_completion_is_idempotent_and_attaches_verified_store_cover(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createPendingCover($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getObjectMetadata')->twice()->andReturn(
            new StoredObjectMetadata($mediaFile->upload_object_key, 2048, 'image/webp'),
            new StoredObjectMetadata($mediaFile->object_key, 2048, 'image/webp'),
        );
        $storage->shouldReceive('promoteUploadObject')->once()->with(
            MediaVisibility::Public, $mediaFile->upload_object_key, $mediaFile->object_key,
        );
        $storage->shouldReceive('getPublicMediaUrl')->twice()->with($mediaFile->object_key)->andReturn('https://media.test/cover.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $path = '/api/v1/media/uploads/'.$mediaFile->id.'/completion';
        $this->postJson($path)->assertOk()->assertJsonPath('data.status', 'uploaded');
        $this->postJson($path)->assertOk()->assertJsonPath('data.id', $mediaFile->id);
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'cover_media_file_id' => $mediaFile->id]);
    }

    public function test_r2_promotion_failure_marks_upload_failed_and_retains_cleanup_key(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createPendingCover($owner, $store);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getObjectMetadata')->once()->andReturn(
            new StoredObjectMetadata($mediaFile->upload_object_key, 2048, 'image/webp'),
        );
        $storage->shouldReceive('promoteUploadObject')->once()->andThrow(new \RuntimeException('R2 unavailable'));
        $this->app->instance(MediaStorageInterface::class, $storage);

        try {
            app(CompleteMediaUploadCommand::class)->completeMediaUpload($owner, $mediaFile->id);
            $this->fail('Expected the storage failure to be rethrown.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('R2 unavailable', $exception->getMessage());
        }

        $this->assertDatabaseHas('media_files', [
            'id' => $mediaFile->id, 'status' => 'failed', 'upload_object_key' => $mediaFile->upload_object_key,
        ]);
    }

    public function test_private_media_access_is_limited_to_uploader_or_active_store_owner(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $store = $this->createStore($owner);
        $mediaFile = $this->createUploadedPrivateEvidence($outsider, $store);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedDownloadUrl')->once()->with($mediaFile->object_key, Mockery::type(\DateTimeImmutable::class))
            ->andReturn('https://private.test/signed');
        $this->app->instance(MediaStorageInterface::class, $storage);

        Sanctum::actingAs($outsider);
        $this->getJson('/api/v1/media/'.$mediaFile->id.'/access')->assertNotFound();
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/media/'.$mediaFile->id.'/access')
            ->assertOk()->assertJsonPath('url', 'https://private.test/signed');
    }

    private function uploadPayload(string $storeId): array
    {
        return [
            'purpose' => 'store_cover', 'ownerType' => 'store', 'ownerId' => $storeId,
            'fileName' => 'cover.webp', 'mimeType' => 'image/webp', 'sizeInBytes' => 2048,
        ];
    }

    private function createStore(User $owner): Store
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Owner store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        return $store;
    }

    private function createPendingCover(User $owner, Store $store): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'store_cover',
            'owner_type' => 'store', 'owner_id' => $store->id,
            'object_key' => 'stores/'.$store->id.'/store_cover/test-key',
            'upload_object_key' => 'stores/'.$store->id.'/store_cover/test-key/pending', 'visibility' => MediaVisibility::Public,
            'mime_type' => 'image/webp', 'expected_size' => 2048, 'status' => 'pending', 'expires_at' => now()->addMinutes(10),
        ]);
    }

    private function createUploadedPrivateEvidence(User $uploader, Store $store): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $uploader->id, 'store_id' => $store->id, 'purpose' => 'store_verification',
            'owner_type' => 'store', 'owner_id' => $store->id,
            'object_key' => 'stores/'.$store->id.'/store_verification/private-key', 'visibility' => MediaVisibility::Private,
            'mime_type' => 'application/pdf', 'expected_size' => 4000, 'actual_size' => 4000,
            'status' => 'uploaded', 'expires_at' => now()->addMinutes(10), 'uploaded_at' => now(),
        ]);
    }

}
