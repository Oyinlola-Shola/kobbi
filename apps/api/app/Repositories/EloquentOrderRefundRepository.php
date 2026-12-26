<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RefundWorkflowStatus;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentOrderRefundRepository implements OrderRefundRepositoryInterface
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function forDispute(string $id): ?object
    {
        return DB::table('order_refunds')->where('dispute_id', $id)->first();
    }

    public function lock(string $id): object
    {
        return DB::table('order_refunds')->where('id', $id)->lockForUpdate()->firstOrFail();
    }

    public function create(array $attributes): object
    {
        DB::table('order_refunds')->insert([...$attributes, 'created_at' => now(), 'updated_at' => now()]);

        return $this->lock($attributes['id']);
    }

    public function update(string $id, RefundWorkflowStatus $status, ?string $transactionId = null): void
    {
        $values = ['status' => $status->value, 'updated_at' => now()];
        if ($transactionId !== null) {
            $values['settlement_transaction_id'] = $transactionId;
        }
        DB::table('order_refunds')->where('id', $id)->update($values);
    }

    public function markPending(string $disputeId, User $actor, string $reason, string $escrowId): void
    {
        DB::table('order_disputes')->where('id', $disputeId)->update(['status' => 'buyer_pending', 'resolved_by' => $actor->id,
            'resolution_reason' => $reason, 'updated_at' => now()]);
        DB::table('order_escrows')->where('id', $escrowId)->update(['status' => 'refund_pending', 'updated_at' => now()]);
        PlatformAdminAuditLog::query()->create(['actor_user_id' => $actor->id, 'action' => 'dispute.buyer_pending:'.$disputeId,
            'reason' => $reason, 'created_at' => now()]);
    }

    public function complete(object $refund, string $transactionId): void
    {
        $this->update($refund->id, RefundWorkflowStatus::Completed, $transactionId);
        DB::table('order_disputes')->where('id', $refund->dispute_id)
            ->update(['status' => 'buyer_resolved', 'resolved_at' => now(), 'updated_at' => now()]);
        DB::table('order_escrows')->where('order_id', $refund->order_id)->update(['status' => 'refunded', 'updated_at' => now()]);
    }

    public function pending(int $limit): array
    {
        return DB::table('order_refunds')->whereIn('status', [RefundWorkflowStatus::FundingReady->value,
            RefundWorkflowStatus::FundingSubmitted->value, RefundWorkflowStatus::RefundReady->value,
            RefundWorkflowStatus::RefundSubmitted->value])->orderBy('updated_at')->limit($limit)->pluck('id')->all();
    }

    public function buyerList(User $buyer, string $orderId): array
    {
        $this->orders->buyerOrder($buyer, $orderId);

        return DB::table('order_refunds')->where('order_id', $orderId)->get()->map(fn ($refund) => [
            'id' => $refund->id, 'status' => $refund->status, 'amount' => ['amountMinor' => (int) $refund->amount_minor,
                'currency' => $refund->currency], 'createdAt' => $refund->created_at,
        ])->all();
    }
}
