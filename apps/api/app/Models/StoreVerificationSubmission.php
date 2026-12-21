<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StoreVerificationSubmissionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['store_id', 'submitted_by_user_id', 'reviewed_by_user_id', 'status', 'review_reason', 'submitted_at', 'reviewed_at'])]
final class StoreVerificationSubmission extends Model
{
    use HasUuids;

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function mediaFiles(): BelongsToMany
    {
        return $this->belongsToMany(MediaFile::class, 'store_verification_submission_media', 'submission_id', 'media_file_id')
            ->withPivot(['store_id', 'id', 'created_at']);
    }

    protected function casts(): array
    {
        return [
            'status' => StoreVerificationSubmissionStatus::class,
            'submitted_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime',
        ];
    }
}
