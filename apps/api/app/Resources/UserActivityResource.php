<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $activity = $this->resource;
        assert($activity instanceof UserActivity);

        return ['id' => $activity->id, 'actorId' => $activity->user_id, 'actorName' => $request->user()->name,
            'action' => $activity->type->value, 'subject' => $activity->subject_id,
            'occurredAt' => $activity->created_at, 'outcome' => 'success'];
    }
}
