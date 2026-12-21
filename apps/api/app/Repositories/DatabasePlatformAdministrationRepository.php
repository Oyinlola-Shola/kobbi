<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PlatformPermission;
use App\Enums\OrderDisputeStatus;
use App\Enums\UserNotificationType;
use App\Errors\OrderDisputeUnavailableException;
use App\Services\Notifications\Commands\CreateUserNotificationCommand;
use Illuminate\Support\Str;
use App\Interfaces\PlatformAdministrationRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DatabasePlatformAdministrationRepository implements PlatformAdministrationRepositoryInterface
{
    public function __construct(private CreateUserNotificationCommand $notifications) {}

    public function dismissOrderDispute(string $disputeId, string $actorId, string $reason): array
    {
        return DB::transaction(function () use ($disputeId, $actorId, $reason): array {
            $reference = DB::table('order_disputes')->where('id', $disputeId)->firstOrFail();
            DB::table('orders')->where('id', $reference->order_id)->lockForUpdate()->firstOrFail();
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->firstOrFail();
            if (DB::table('order_dispute_dismissals')->where('dispute_id', $disputeId)->exists()) {
                return ['id' => $disputeId, 'status' => $dispute->status];
            }
            if (DB::table('order_refunds')->where('dispute_id', $disputeId)->exists()
                || $dispute->status !== OrderDisputeStatus::Open->value) {
                throw new OrderDisputeUnavailableException;
            }
            DB::table('order_dispute_dismissals')->insert(['id' => (string) Str::uuid(), 'dispute_id' => $disputeId,
                'actor_id' => $actorId, 'reason' => $reason, 'created_at' => now()]);
            DB::table('order_disputes')->where('id', $disputeId)->update(['status' => OrderDisputeStatus::Resolved->value]);
            $this->notifications->createUserNotification($dispute->buyer_user_id, UserNotificationType::DisputeDismissed,
                ['orderId' => $dispute->order_id, 'disputeId' => $disputeId]);

            return ['id' => $disputeId, 'status' => OrderDisputeStatus::Resolved->value];
        });
    }

    public function hasPlatformPermission(string $userId, PlatformPermission $permission): bool
    {
        return DB::table('platform_user_permissions')->where('user_id', $userId)->where('permission', $permission->value)->exists();
    }

    public function getAdministrativeDisputes(): array
    {
        $page = DB::table('order_disputes')->orderByDesc('created_at')->orderByDesc('id')->paginate(25);

        return ['data' => $page->items(), 'meta' => ['currentPage' => $page->currentPage(),
            'lastPage' => $page->lastPage(), 'total' => $page->total()]];
    }

    public function getAdministrativeDispute(string $disputeId): array
    {
        $dispute = DB::table('order_disputes')->where('id', $disputeId)->firstOrFail();
        $evidence = DB::table('order_dispute_evidence')->where('dispute_id', $disputeId)->orderBy('created_at')->get();

        return ['dispute' => $dispute, 'evidence' => $evidence];
    }
}
