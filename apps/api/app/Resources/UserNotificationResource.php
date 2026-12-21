<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserNotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'type' => $this->type, 'data' => json_decode($this->data, true, flags: JSON_THROW_ON_ERROR),
            'readAt' => $this->read_at, 'createdAt' => $this->created_at];
    }
}
