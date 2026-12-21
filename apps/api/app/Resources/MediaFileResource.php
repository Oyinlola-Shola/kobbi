<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MediaFileResource extends JsonResource
{
    public function __construct(MediaFile $resource, private readonly string $publicUrl)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $media = $this->resource;
        assert($media instanceof MediaFile);

        return [
            'id' => $media->id,
            'purpose' => $media->purpose->value,
            'status' => $media->status->value,
            'mimeType' => $media->mime_type,
            'sizeBytes' => $media->actual_size_bytes,
            'url' => $this->publicUrl,
            'uploadedAt' => $media->uploaded_at?->toIso8601String(),
        ];
    }
}
