<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use App\Enums\MediaVisibility;
use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MediaFileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mediaFile = $this->resource;
        assert($mediaFile instanceof MediaFile);
        $url = $mediaFile->visibility === MediaVisibility::Public
            ? app(MediaStorageInterface::class)->getPublicMediaUrl($mediaFile->object_key)
            : null;

        return [
            'id' => $mediaFile->id,
            'purpose' => $mediaFile->purpose,
            'visibility' => $mediaFile->visibility->value,
            'mimeType' => $mediaFile->mime_type,
            'sizeInBytes' => $mediaFile->actual_size,
            'status' => $mediaFile->status->value,
            'url' => $url,
            'uploadedAt' => $mediaFile->uploaded_at?->toIso8601String(),
        ];
    }
}
