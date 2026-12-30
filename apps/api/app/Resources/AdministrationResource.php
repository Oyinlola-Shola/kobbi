<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\PlatformAdminAuditLog;
use App\Models\Store;
use App\Models\User;

final class AdministrationResource
{
    public static function user(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'emailVerifiedAt' => $user->email_verified_at, 'platformRole' => $user->platform_role?->value,
            'createdAt' => $user->created_at];
    }

    public static function store(Store $store): array
    {
        return ['id' => $store->id, 'name' => $store->name, 'slug' => $store->slug,
            'publicationStatus' => $store->publication_status->value, 'ownerUserId' => $store->owner_user_id,
            'createdAt' => $store->created_at];
    }

    public static function audit(PlatformAdminAuditLog $entry): array
    {
        return ['id' => $entry->id, 'actorId' => $entry->actor_user_id, 'subjectId' => $entry->subject_user_id,
            'action' => $entry->action, 'reason' => $entry->reason, 'createdAt' => $entry->created_at];
    }
}
