<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\StoreMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $member = $this->resource;
        assert($member instanceof StoreMember);

        return [
            'id' => $member->id,
            'userId' => $member->user_id,
            'name' => $member->user->name,
            'email' => $member->user->email,
            'role' => $member->role,
            'status' => $member->status->value,
            'createdAt' => $member->created_at?->toIso8601String(),
        ];
    }
}
