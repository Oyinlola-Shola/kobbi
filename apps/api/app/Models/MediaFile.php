<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaVisibility;
use App\Enums\MediaFileStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['user_id', 'store_id', 'purpose', 'owner_type', 'owner_id', 'object_key', 'upload_object_key', 'visibility', 'mime_type', 'expected_size', 'actual_size', 'status', 'expires_at', 'uploaded_at'])]
final class MediaFile extends Model
{
    use HasUuids;

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function verificationSubmissions(): BelongsToMany
    {
        return $this->belongsToMany(StoreVerificationSubmission::class, 'store_verification_submission_media', 'media_file_id', 'submission_id')
            ->withPivot(['store_id', 'id', 'created_at']);
    }

    protected function casts(): array
    {
        return [
            'visibility' => MediaVisibility::class,
            'status' => MediaFileStatus::class,
            'expected_size' => 'integer',
            'actual_size' => 'integer',
            'expires_at' => 'immutable_datetime',
            'uploaded_at' => 'immutable_datetime',
        ];
    }
}
