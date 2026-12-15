<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Media;

use App\Enums\PlatformPermission;
use App\Enums\PlatformRole;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Models\MediaFile;
use App\Models\PlatformUserPermission;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\StoreVerificationSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Mockery;
use App\Interfaces\MediaStorageInterface;
use Tests\TestCase;

final class StoreVerificationEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_submit_only_completed_private_verification_media(): void
    {
        $owner = User::factory()->create();
        $store = $this->ownedStore($owner);
        $evidence = $this->evidence($owner, $store);
        Sanctum::actingAs($owner);

        $response = $this->postJson('/api/v1/stores/'.$store->id.'/verification/evidence', ['mediaFileIds' => [$evidence->id]])
            ->assertCreated()->assertJsonPath('data.status', 'pending_review');
        $this->assertDatabaseHas('store_verification_submission_media', [
            'submission_id' => $response->json('data.id'), 'media_file_id' => $evidence->id,
        ]);
    }

    public function test_owner_cannot_submit_foreign_or_unuploaded_media(): void
    {
        $owner = User::factory()->create();
        $store = $this->ownedStore($owner);
        $outsider = User::factory()->create();
        $foreign = $this->evidence($outsider, $store);
        $pending = $this->evidence($owner, $store, 'pending');
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores/'.$store->id.'/verification/evidence', ['mediaFileIds' => [$foreign->id]])
            ->assertUnprocessable();
        $this->postJson('/api/v1/stores/'.$store->id.'/verification/evidence', ['mediaFileIds' => [$pending->id]])
            ->assertUnprocessable();
        $this->assertDatabaseCount('store_verification_submissions', 0);
    }

    public function test_only_permissioned_reviewer_can_list_decide_and_access_evidence(): void
    {
        $owner = User::factory()->create();
        $store = $this->ownedStore($owner);
        $evidence = $this->evidence($owner, $store);
        $submission = StoreVerificationSubmission::query()->create([
            'store_id' => $store->id, 'submitted_by_user_id' => $owner->id,
            'status' => 'pending_review', 'submitted_at' => now(),
        ]);
        DB::table('store_verification_submission_media')->insert([
            'id' => (string) str()->uuid(), 'store_id' => $store->id, 'submission_id' => $submission->id,
            'media_file_id' => $evidence->id, 'created_at' => now(),
        ]);
        $reviewer = User::factory()->create(['email_verified_at' => now()]);
        $reviewer->forceFill(['platform_role' => PlatformRole::Admin])->save();
        Sanctum::actingAs($reviewer);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('createSignedDownloadUrl');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/administration/verifications')->assertForbidden();
        $this->postJson('/api/v1/administration/verifications/'.$submission->id.'/decision', [
            'decision' => 'approved', 'reason' => 'Documents checked',
        ])->assertForbidden();
        $this->getJson('/api/v1/media/'.$evidence->id.'/access')->assertNotFound();

        $superadmin = User::factory()->create(['email_verified_at' => now()]);
        $superadmin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        PlatformUserPermission::query()->create([
            'user_id' => $reviewer->id, 'granted_by_user_id' => $superadmin->id,
            'permission' => PlatformPermission::StoreVerificationReview->value,
        ]);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('createSignedDownloadUrl')->once()->andReturn('https://private.test/evidence');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $this->getJson('/api/v1/administration/verifications')->assertOk()
            ->assertJsonPath('data.0.id', $submission->id)->assertJsonMissingPath('data.0.mediaFiles.0.url');
        $this->getJson('/api/v1/media/'.$evidence->id.'/access')->assertOk()
            ->assertJsonPath('url', 'https://private.test/evidence');
        $this->postJson('/api/v1/administration/verifications/'.$submission->id.'/decision', [
            'decision' => 'approved', 'reason' => 'Documents checked',
        ])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertDatabaseHas('stores', [
            'id' => $store->id, 'publication_status' => StorePublicationStatus::Published->value,
        ]);
        $this->postJson('/api/v1/administration/verifications/'.$submission->id.'/decision', [
            'decision' => 'rejected', 'reason' => 'Duplicate decision',
        ])->assertUnprocessable();
        $rejectedStore = $this->ownedStore($owner);
        $rejectedSubmission = StoreVerificationSubmission::query()->create([
            'store_id' => $rejectedStore->id, 'submitted_by_user_id' => $owner->id,
            'status' => 'pending_review', 'submitted_at' => now(),
        ]);
        $this->postJson('/api/v1/administration/verifications/'.$rejectedSubmission->id.'/decision', [
            'decision' => 'rejected', 'reason' => 'Evidence is incomplete',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->assertDatabaseHas('stores', [
            'id' => $rejectedStore->id, 'publication_status' => StorePublicationStatus::Draft->value,
        ]);
    }

    public function test_only_superadmin_can_grant_an_allowlisted_platform_permission(): void
    {
        $target = User::factory()->create(['email_verified_at' => now()]);
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $administrator->forceFill(['platform_role' => PlatformRole::Admin])->save();
        Sanctum::actingAs($administrator);
        $payload = ['permission' => PlatformPermission::StoreVerificationReview->value, 'reason' => 'Review evidence'];

        $this->postJson('/api/v1/administration/administrators/'.$target->id.'/permissions', $payload)->assertForbidden();
        $this->assertDatabaseCount('platform_user_permissions', 0);

        $superadmin = User::factory()->create(['email_verified_at' => now()]);
        $superadmin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        Sanctum::actingAs($superadmin);
        $this->postJson('/api/v1/administration/administrators/'.$target->id.'/permissions', $payload)->assertNoContent();
        $this->assertDatabaseHas('platform_user_permissions', [
            'user_id' => $target->id, 'permission' => PlatformPermission::StoreVerificationReview->value,
        ]);
        $this->assertDatabaseHas('platform_admin_audit_logs', [
            'actor_user_id' => $superadmin->id, 'subject_user_id' => $target->id,
            'action' => 'platform.permission.granted:stores.verification.review',
        ]);
    }

    public function test_owner_can_remove_rejected_evidence_while_preserving_submission_history(): void
    {
        $owner = User::factory()->create();
        $store = $this->ownedStore($owner);
        $evidence = $this->evidence($owner, $store);
        $submission = StoreVerificationSubmission::query()->create([
            'store_id' => $store->id, 'submitted_by_user_id' => $owner->id,
            'status' => 'rejected', 'review_reason' => 'Evidence is unreadable',
            'submitted_at' => now()->subDay(), 'reviewed_at' => now(),
        ]);
        DB::table('store_verification_submission_media')->insert([
            'id' => (string) str()->uuid(), 'store_id' => $store->id, 'submission_id' => $submission->id,
            'media_file_id' => $evidence->id, 'created_at' => now(),
        ]);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('deleteObject')->once()->with($evidence->visibility, $evidence->object_key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->deleteJson('/api/v1/stores/'.$store->id.'/verification/evidence/'.$evidence->id)->assertNoContent();

        $this->assertDatabaseHas('store_verification_submissions', ['id' => $submission->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('store_verification_submission_media', ['submission_id' => $submission->id, 'media_file_id' => $evidence->id]);
        $this->assertDatabaseHas('media_files', ['id' => $evidence->id, 'status' => 'removed']);
        $this->getJson('/api/v1/media/'.$evidence->id.'/access')->assertNotFound();
    }

    public function test_owner_cannot_remove_evidence_while_submission_is_pending_or_approved(): void
    {
        $owner = User::factory()->create();
        $store = $this->ownedStore($owner);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('deleteObject');
        $this->app->instance(MediaStorageInterface::class, $storage);

        foreach (['pending_review', 'approved'] as $status) {
            $evidence = $this->evidence($owner, $store);
            $submission = StoreVerificationSubmission::query()->create([
                'store_id' => $store->id, 'submitted_by_user_id' => $owner->id,
                'status' => $status, 'submitted_at' => now(),
            ]);
            DB::table('store_verification_submission_media')->insert([
                'id' => (string) str()->uuid(), 'store_id' => $store->id, 'submission_id' => $submission->id,
                'media_file_id' => $evidence->id, 'created_at' => now(),
            ]);
            $this->deleteJson('/api/v1/stores/'.$store->id.'/verification/evidence/'.$evidence->id)->assertNotFound();
            $this->assertDatabaseHas('media_files', ['id' => $evidence->id, 'status' => 'uploaded']);
        }
    }

    private function ownedStore(User $owner): Store
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Evidence Store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        return $store;
    }

    private function evidence(User $uploader, Store $store, string $status = 'uploaded'): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $uploader->id, 'store_id' => $store->id, 'purpose' => 'store_verification',
            'owner_type' => 'store', 'owner_id' => $store->id,
            'object_key' => 'stores/'.$store->id.'/store_verification/'.str()->uuid(),
            'visibility' => 'private', 'mime_type' => 'application/pdf', 'expected_size' => 4000,
            'actual_size' => $status === 'uploaded' ? 4000 : null, 'status' => $status,
            'expires_at' => now()->addHours(1), 'uploaded_at' => $status === 'uploaded' ? now() : null,
        ]);
    }
}
