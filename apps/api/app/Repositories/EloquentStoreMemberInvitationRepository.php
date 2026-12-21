<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberStatus;
use App\Errors\StoreMemberInvitationConflictException;
use App\Errors\StoreMemberInvitationInvalidException;
use App\Interfaces\StoreMemberInvitationRepositoryInterface;
use App\Models\StoreMember;
use App\Models\StoreMemberInvitation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class EloquentStoreMemberInvitationRepository implements StoreMemberInvitationRepositoryInterface
{
    public function createStoreMemberInvitation(
        string $storeId,
        User $inviter,
        string $email,
        string $role,
        string $tokenHash,
        Carbon $expiresAt,
    ): StoreMemberInvitation {
        return DB::transaction(function () use ($storeId, $inviter, $email, $role, $tokenHash, $expiresAt): StoreMemberInvitation {
            $storeLock = DB::table('stores')->where('id', $storeId)->lockForUpdate()->exists();
            abort_unless($storeLock, 404);
            $activeMemberExists = DB::table('store_members')->join('users', 'users.id', '=', 'store_members.user_id')
                ->where('store_members.store_id', $storeId)->where('store_members.status', StoreMemberStatus::Active->value)
                ->where('users.email', $email)->exists();
            if ($activeMemberExists) {
                throw new StoreMemberInvitationConflictException;
            }

            StoreMemberInvitation::query()->where('store_id', $storeId)->where('email', $email)
                ->whereNull('accepted_at')->delete();

            return StoreMemberInvitation::query()->create([
                'store_id' => $storeId,
                'invited_by_user_id' => $inviter->id,
                'email' => $email,
                'role' => $role,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
            ]);
        });
    }

    public function acceptStoreMemberInvitation(string $storeId, User $user, string $tokenHash): StoreMember
    {
        return DB::transaction(function () use ($storeId, $user, $tokenHash): StoreMember {
            $invitation = StoreMemberInvitation::query()->where('store_id', $storeId)->where('token_hash', $tokenHash)
                ->lockForUpdate()->first();
            if ($invitation === null || $invitation->accepted_at !== null || $invitation->expires_at->isPast()
                || $user->email_verified_at === null || ! hash_equals($invitation->email, $user->email)) {
                throw new StoreMemberInvitationInvalidException;
            }

            $member = StoreMember::query()->where('store_id', $storeId)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($member?->status === StoreMemberStatus::Active) {
                throw new StoreMemberInvitationConflictException;
            }

            $member ??= new StoreMember(['store_id' => $storeId, 'user_id' => $user->id]);
            $member->role = $invitation->role;
            $member->status = StoreMemberStatus::Active;
            $member->save();
            $invitation->accepted_at = now();
            $invitation->save();

            return $member->load('user');
        });
    }

    public function deleteStoreMemberInvitation(string $invitationId): void
    {
        StoreMemberInvitation::query()->whereKey($invitationId)->whereNull('accepted_at')->delete();
    }
}
