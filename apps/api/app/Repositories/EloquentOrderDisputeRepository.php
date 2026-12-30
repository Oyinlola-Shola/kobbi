<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\MediaFile;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentOrderDisputeRepository implements OrderDisputeRepositoryInterface
{
    public function __construct(private OrderRepositoryInterface $orders, private PlatformAccessRepositoryInterface $permissions) {}

    public function listBuyer(User $buyer, string $orderId): array
    {
        $this->orders->buyerOrder($buyer, $orderId);

        return DB::table('order_disputes')->where('order_id', $orderId)->orderByDesc('created_at')->get()
            ->map(fn ($dispute) => $this->describe($dispute))->all();
    }

    public function create(string $id, string $orderId, string $buyerId, string $reason, string $previousStatus): array
    {
        DB::table('order_disputes')->insert(['id' => $id, 'order_id' => $orderId, 'buyer_user_id' => $buyerId,
            'reason' => $reason, 'previous_status' => $previousStatus, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);

        return ['id' => $id, 'orderId' => $orderId, 'reason' => $reason, 'status' => 'open'];
    }

    public function attachEvidence(User $buyer, string $orderId, string $disputeId, string $mediaId): array
    {
        $dispute = DB::table('order_disputes')->where('id', $disputeId)->where('order_id', $orderId)
            ->where('buyer_user_id', $buyer->id)->where('status', 'open')->lockForUpdate()->firstOrFail();
        MediaFile::query()->whereKey($mediaId)->where('user_id', $buyer->id)->whereNull('store_id')
            ->where('purpose', MediaPurpose::SupportEvidence->value)->where('visibility', MediaVisibility::Private->value)
            ->where('status', MediaFileStatus::Uploaded->value)->firstOrFail();
        if (DB::table('order_dispute_evidence')->where('dispute_id', $disputeId)->where('media_file_id', $mediaId)->exists()) {
            throw new RequestConflictException();
        }
        $id = (string) Str::uuid();
        DB::table('order_dispute_evidence')->insert(['id' => $id, 'dispute_id' => $dispute->id,
            'media_file_id' => $mediaId, 'actor_user_id' => $buyer->id, 'created_at' => now()]);

        return ['id' => $id, 'mediaFileId' => $mediaId];
    }

    public function listAdministration(User $actor, int $perPage): CursorPaginator
    {
        $this->authorizeReviewer($actor);

        return DB::table('order_disputes')->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function administration(User $actor, string $disputeId): array
    {
        $this->authorizeReviewer($actor);

        return $this->describe(DB::table('order_disputes')->where('id', $disputeId)->firstOrFail());
    }

    public function lock(string $disputeId): object
    {
        return DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->firstOrFail();
    }

    public function resolveForSeller(User $actor, string $disputeId, string $reason): void
    {
        $this->authorizeResolver($actor);
        DB::table('order_disputes')->where('id', $disputeId)->update(['status' => 'seller_resolved',
            'resolved_by' => $actor->id, 'resolution_reason' => $reason, 'resolved_at' => now(), 'updated_at' => now()]);
        PlatformAdminAuditLog::query()->create(['actor_user_id' => $actor->id, 'action' => 'dispute.seller_resolved:'.$disputeId,
            'reason' => $reason, 'created_at' => now()]);
    }

    public function authorizeReviewer(User $actor): void
    {
        if (! $this->permissions->hasPermission($actor, PlatformPermission::DisputesReview)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::DisputesReview->value);
        }
    }

    public function authorizeResolver(User $actor): void
    {
        $this->authorizeReviewer($actor);
        if (! $this->permissions->hasPermission($actor, PlatformPermission::DisputesResolve)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::DisputesResolve->value);
        }
    }

    private function describe(object $dispute): array
    {
        return ['id' => $dispute->id, 'orderId' => $dispute->order_id, 'reason' => $dispute->reason,
            'status' => $dispute->status, 'createdAt' => $dispute->created_at, 'resolvedAt' => $dispute->resolved_at,
            'evidence' => DB::table('order_dispute_evidence')->where('dispute_id', $dispute->id)->pluck('media_file_id')->all()];
    }
}
