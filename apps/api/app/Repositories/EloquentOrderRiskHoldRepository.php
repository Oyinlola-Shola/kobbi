<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderRiskHoldRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentOrderRiskHoldRepository implements OrderRiskHoldRepositoryInterface
{
    public function __construct(private PlatformAccessRepositoryInterface $permissions) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function active(string $orderId): bool
    {
        return DB::table('order_risk_holds')->where('order_id', $orderId)->whereNull('released_at')->exists();
    }

    public function authorize(User $actor): void
    {
        if (! $this->permissions->hasPermission($actor, PlatformPermission::RiskManage)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::RiskManage->value);
        }
    }

    public function place(User $actor, string $orderId, string $reason): string
    {
        if ($this->active($orderId)) {
            throw new RequestConflictException();
        }
        $id = (string) Str::uuid();
        DB::table('order_risk_holds')->insert(['id' => $id, 'order_id' => $orderId, 'placed_by' => $actor->id,
            'reason' => $reason, 'created_at' => now()]);
        $this->audit($actor, 'risk.hold:'.$id, $reason);

        return $id;
    }

    public function release(User $actor, string $orderId, string $reason): string
    {
        $hold = DB::table('order_risk_holds')->where('order_id', $orderId)->whereNull('released_at')->lockForUpdate()->first();
        if ($hold === null) {
            throw new RequestConflictException();
        }
        DB::table('order_risk_holds')->where('id', $hold->id)
            ->update(['released_by' => $actor->id, 'release_reason' => $reason, 'released_at' => now()]);
        $this->audit($actor, 'risk.release:'.$hold->id, $reason);

        return $hold->id;
    }

    private function audit(User $actor, string $action, string $reason): void
    {
        PlatformAdminAuditLog::query()->create(['actor_user_id' => $actor->id, 'action' => $action, 'reason' => $reason, 'created_at' => now()]);
    }
}
