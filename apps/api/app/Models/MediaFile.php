<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'uploaded_by_user_id', 'purpose', 'status', 'visibility', 'original_file_name', 'object_key', 'mime_type', 'expected_size_bytes', 'actual_size_bytes', 'uploaded_at'])]
final class MediaFile extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'purpose' => MediaPurpose::class,
            'status' => MediaFileStatus::class,
            'visibility' => MediaVisibility::class,
            'expected_size_bytes' => 'integer',
            'actual_size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }
}
