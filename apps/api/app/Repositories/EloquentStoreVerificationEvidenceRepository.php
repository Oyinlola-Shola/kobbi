<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Enums\StoreVerificationSubmissionStatus;
use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Models\MediaFile;
use App\Models\Store;
use App\Models\StoreVerificationSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EloquentStoreVerificationEvidenceRepository implements StoreVerificationEvidenceRepositoryInterface
{
    public function submitEvidence(User $owner, string $storeId, array $mediaFileIds): StoreVerificationSubmission
    {
        return DB::transaction(function () use ($owner, $storeId, $mediaFileIds): StoreVerificationSubmission {
            $store = $this->ownedStore($owner, $storeId);
            if (StoreVerificationSubmission::query()->where('store_id', $store->id)
                ->where('status', StoreVerificationSubmissionStatus::PendingReview->value)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['evidence' => ValidationErrorMessage::A_VERIFICATION_SUBMISSION_IS_ALREADY_AWAITING_REVIEW]);
            }
            $files = MediaFile::query()->where('store_id', $store->id)->whereIn('id', $mediaFileIds)
                ->where('user_id', $owner->id)->where('purpose', MediaPurpose::StoreVerification->value)->where('visibility', MediaVisibility::Private->value)
                ->where('status', MediaFileStatus::Uploaded->value)->lockForUpdate()->get();
            if ($files->count() !== count(array_unique($mediaFileIds)) || $files->isEmpty()) {
                throw ValidationException::withMessages(['mediaFileIds' => ValidationErrorMessage::EVIDENCE_MUST_BE_COMPLETED_PRIVATE_VERIFICATION_UPLOADS_OWNED_BY_THIS_STORE_OWNER]);
            }
            $submission = StoreVerificationSubmission::query()->create([
                'store_id' => $store->id, 'submitted_by_user_id' => $owner->id,
                'status' => StoreVerificationSubmissionStatus::PendingReview, 'submitted_at' => now(),
            ]);
            foreach ($files as $file) {
                DB::table('store_verification_submission_media')->insert([
                    'id' => (string) str()->uuid(), 'store_id' => $store->id, 'submission_id' => $submission->id,
                    'media_file_id' => $file->id, 'created_at' => now(),
                ]);
            }
            return $submission->load('mediaFiles');
        });
    }

    public function findLatestForOwner(User $owner, string $storeId): ?StoreVerificationSubmission
    {
        $store = $this->ownedStore($owner, $storeId);
        return StoreVerificationSubmission::query()->where('store_id', $store->id)->with('mediaFiles')->latest('submitted_at')->first();
    }

    public function listPendingReviews(int $limit): Collection
    {
        return StoreVerificationSubmission::query()->where('status', StoreVerificationSubmissionStatus::PendingReview->value)
            ->with(['store', 'mediaFiles'])
            ->orderBy('submitted_at')->limit($limit)->get();
    }

    public function decideReview(User $reviewer, string $submissionId, StoreVerificationSubmissionStatus $decision, string $reason): StoreVerificationSubmission
    {
        return DB::transaction(function () use ($reviewer, $submissionId, $decision, $reason): StoreVerificationSubmission {
            $storeId = StoreVerificationSubmission::query()->whereKey($submissionId)->value('store_id');
            $store = Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $submission = StoreVerificationSubmission::query()->whereKey($submissionId)
                ->where('store_id', $store->id)->lockForUpdate()->firstOrFail();
            if ($submission->status !== StoreVerificationSubmissionStatus::PendingReview) {
                throw ValidationException::withMessages(['decision' => ValidationErrorMessage::THIS_SUBMISSION_HAS_ALREADY_BEEN_REVIEWED]);
            }
            $submission->forceFill([
                'status' => $decision, 'reviewed_by_user_id' => $reviewer->id,
                'review_reason' => trim($reason), 'reviewed_at' => now(),
            ])->save();
            $store->forceFill([
                'publication_status' => $decision === StoreVerificationSubmissionStatus::Approved
                    ? StorePublicationStatus::Published
                    : StorePublicationStatus::Draft,
            ])->save();
            return $submission->load('mediaFiles');
        });
    }

    private function ownedStore(User $owner, string $storeId): Store
    {
        $store = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($membership) => $membership
            ->where('user_id', $owner->id)->where('role', StoreMemberRole::Owner->value)
            ->where('status', StoreMemberStatus::Active->value))->lockForUpdate()->first();
        return $store ?? throw (new ModelNotFoundException())->setModel(Store::class, [$storeId]);
    }
}
