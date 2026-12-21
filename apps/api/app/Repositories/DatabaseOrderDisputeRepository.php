<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderDisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\UserNotificationType;
use App\Services\Notifications\Commands\CreateUserNotificationCommand;
use App\Errors\OrderDisputeUnavailableException;
use App\Interfaces\OrderDisputeRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseOrderDisputeRepository implements OrderDisputeRepositoryInterface
{
    public function __construct(private CreateUserNotificationCommand $notifications) {}

    public function openOrderDispute(string $userId, string $orderId, string $reason): array
    {
        return DB::transaction(function () use ($userId, $orderId, $reason): array {
            $order = DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->lockForUpdate()->firstOrFail();
            if ($order->status !== OrderStatus::Paid->value || DB::table('order_disputes')->where('order_id', $orderId)->exists()) {
                throw new OrderDisputeUnavailableException;
            }
            $dispute = ['id' => (string) Str::uuid(), 'order_id' => $orderId, 'store_id' => $order->store_id,
                'buyer_user_id' => $userId, 'status' => OrderDisputeStatus::Open->value, 'reason' => $reason, 'created_at' => now()];
            DB::table('order_disputes')->insert($dispute);

            $this->notifications->createUserNotification($userId, UserNotificationType::DisputeOpened, ['orderId' => $orderId, 'disputeId' => $dispute['id']]);

            return $this->disputeResponse((object) $dispute);
        });
    }

    public function getOrderDisputes(string $userId, string $orderId): array
    {
        DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->firstOrFail();

        return DB::table('order_disputes')->where('order_id', $orderId)->where('buyer_user_id', $userId)
            ->get()->map(fn (object $dispute): array => $this->disputeResponse($dispute))->all();
    }

    public function addOrderDisputeEvidence(string $userId, string $orderId, string $disputeId, string $body): array
    {
        return DB::transaction(function () use ($userId, $orderId, $disputeId, $body): array {
            $dispute = DB::table('order_disputes')->where('buyer_user_id', $userId)->where('order_id', $orderId)
                ->where('id', $disputeId)->lockForUpdate()->firstOrFail();
            if ($dispute->status !== OrderDisputeStatus::Open->value) {
                throw new OrderDisputeUnavailableException;
            }
            $id = (string) Str::uuid();
            DB::table('order_dispute_evidence')->insert(['id' => $id, 'dispute_id' => $disputeId,
                'user_id' => $userId, 'body' => $body, 'created_at' => now()]);

            return ['id' => $id, 'disputeId' => $disputeId];
        });
    }

    private function disputeResponse(object $dispute): array
    {
        return ['id' => $dispute->id, 'orderId' => $dispute->order_id, 'status' => $dispute->status,
            'reason' => $dispute->reason, 'createdAt' => (string) $dispute->created_at,
            'evidence' => DB::table('order_dispute_evidence')->where('dispute_id', $dispute->id)
                ->orderBy('created_at')->get(['id', 'body', 'created_at'])->all()];
    }
}
