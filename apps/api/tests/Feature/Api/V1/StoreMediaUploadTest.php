<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Dtos\MediaStorage\SignedUploadUrl;
use App\Dtos\MediaStorage\StoredObjectMetadata;
use App\Enums\MediaVisibility;
use App\Interfaces\MediaStorageInterface;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreMediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_request_and_complete_a_verified_product_image_upload(): void
    {
        $storeId = $this->createStore();
        $objectKey = null;
        $storage = \Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedUploadUrl')->once()->withArgs(
            static function (MediaVisibility $visibility, string $key, string $mimeType, DateTimeImmutable $expiresAt) use (&$objectKey, $storeId): bool {
                $objectKey = $key;

                return $visibility === MediaVisibility::Public && str_starts_with($key, 'stores/'.$storeId.'/products/uploads/')
                    && $mimeType === 'image/png' && $expiresAt > new DateTimeImmutable;
            },
        )->andReturn(new SignedUploadUrl('https://upload.example/signed', ['Content-Type' => 'image/png'], new DateTimeImmutable('+5 minutes')));
        $storage->shouldReceive('getObjectMetadata')->once()->with(MediaVisibility::Public, \Mockery::on(
            static function (string $key) use (&$objectKey): bool {
                return $key === $objectKey;
            },
        ))->andReturnUsing(static fn (MediaVisibility $visibility, string $key): StoredObjectMetadata => new StoredObjectMetadata($key, 42, 'image/png'));
        $storage->shouldReceive('getPublicMediaUrl')->once()->with(\Mockery::on(
            static function (string $key) use (&$objectKey): bool {
                return $key === $objectKey;
            },
        ))->andReturn('https://media.example/products/image.png');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $uploadResponse = $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads', [
            'fileName' => 'product.png', 'mimeType' => 'image/png', 'sizeBytes' => 42,
        ])->assertCreated();
        $this->assertStringContainsString('no-store', $uploadResponse->headers->get('Cache-Control'));
        $upload = $uploadResponse->json('data');
        $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads/'.$upload['mediaFileId'].'/completion')
            ->assertCreated()->assertJsonPath('data.status', 'uploaded')
            ->assertJsonPath('data.url', 'https://media.example/products/image.png');
        $this->assertDatabaseHas('media_files', [
            'id' => $upload['mediaFileId'], 'store_id' => $storeId, 'status' => 'uploaded', 'actual_size_bytes' => 42,
        ]);
    }

    public function test_invalid_upload_metadata_deletes_the_object_and_fails_the_media_record(): void
    {
        $storeId = $this->createStore();
        $objectKey = null;
        $storage = \Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedUploadUrl')->once()->andReturnUsing(
            static function (MediaVisibility $visibility, string $key, string $mimeType, DateTimeImmutable $expiresAt) use (&$objectKey): SignedUploadUrl {
                $objectKey = $key;

                return new SignedUploadUrl('https://upload.example/signed', [], $expiresAt);
            },
        );
        $storage->shouldReceive('getObjectMetadata')->once()->andReturnUsing(
            static fn (MediaVisibility $visibility, string $key): StoredObjectMetadata => new StoredObjectMetadata($key, 41, 'image/png'),
        );
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, \Mockery::on(
            static function (string $key) use (&$objectKey): bool {
                return $key === $objectKey;
            },
        ));
        $this->app->instance(MediaStorageInterface::class, $storage);
        $upload = $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads', [
            'fileName' => 'wrong-size.png', 'mimeType' => 'image/png', 'sizeBytes' => 42,
        ])->assertCreated()->json('data');

        $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads/'.$upload['mediaFileId'].'/completion')
            ->assertStatus(422)->assertJsonPath('error.code', 'MEDIA_UPLOAD_VERIFICATION_FAILED');
        $this->assertDatabaseHas('media_files', ['id' => $upload['mediaFileId'], 'status' => 'failed']);
    }

    public function test_store_media_upload_rejects_unsupported_content_types(): void
    {
        $storeId = $this->createStore();

        $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads', [
            'fileName' => 'script.svg', 'mimeType' => 'image/svg+xml', 'sizeBytes' => 42,
        ])->assertUnprocessable()->assertJsonValidationErrors('mimeType');
        $this->assertDatabaseCount('media_files', 0);
    }

    public function test_expired_upload_is_deleted_and_cannot_be_completed(): void
    {
        $storeId = $this->createStore();
        $objectKey = null;
        $storage = \Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedUploadUrl')->once()->andReturnUsing(
            static function (MediaVisibility $visibility, string $key, string $mimeType, DateTimeImmutable $expiresAt) use (&$objectKey): SignedUploadUrl {
                $objectKey = $key;

                return new SignedUploadUrl('https://upload.example/signed', [], $expiresAt);
            },
        );
        $storage->shouldReceive('deleteObject')->once()->with(MediaVisibility::Public, \Mockery::on(
            static function (string $key) use (&$objectKey): bool {
                return $key === $objectKey;
            },
        ));
        $this->app->instance(MediaStorageInterface::class, $storage);
        $upload = $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads', [
            'fileName' => 'expired.png', 'mimeType' => 'image/png', 'sizeBytes' => 42,
        ])->assertCreated()->json('data');
        DB::table('media_files')->where('id', $upload['mediaFileId'])
            ->update(['created_at' => now()->subMinutes(11)]);

        $this->postJson('/api/v1/stores/'.$storeId.'/media/uploads/'.$upload['mediaFileId'].'/completion')
            ->assertStatus(422)->assertJsonPath('error.code', 'MEDIA_UPLOAD_VERIFICATION_FAILED');
        $this->assertDatabaseHas('media_files', ['id' => $upload['mediaFileId'], 'status' => 'failed']);
    }

    private function createStore(): string
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);

        return $this->postJson('/api/v1/stores', ['name' => 'Media Store'])->assertCreated()->json('data.id');
    }
}
