<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Constants\MaintenanceLimits;
use App\Enums\PaymentCollectionModel;
use App\Enums\PlatformEscrowCoverage;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentPlatformEscrowBalanceRepository implements PlatformEscrowBalanceRepositoryInterface
{
    public function __construct(private PlatformAccessRepositoryInterface $permissions) {}

    public function heldAmounts(): array
    {
        return DB::table('order_escrows as escrow')->join('marketplace_payments as payment', 'payment.id', '=', 'escrow.payment_id')
            ->where('payment.collection_model', PaymentCollectionModel::PlatformEscrow->value)
            ->whereIn('escrow.status', ['held', 'refund_pending'])->groupBy('escrow.currency')
            ->selectRaw('escrow.currency, sum(escrow.locked_minor) as held')->pluck('held', 'currency')
            ->map(fn ($amount) => (int) $amount)->all();
    }

    public function record(string $currency, int $held, ?int $available, ?int $pending, ?int $reserve, string $status): void
    {
        DB::table('platform_escrow_balance_snapshots')->insert([
            'id' => (string) Str::uuid(), 'currency' => $currency, 'held_minor' => $held,
            'available_minor' => $available, 'pending_minor' => $pending, 'reserve_minor' => $reserve,
            'status' => $status, 'created_at' => now(),
        ]);
    }

    public function isRecentlyFunded(string $currency): bool
    {
        $snapshot = DB::table('platform_escrow_balance_snapshots')->where('currency', $currency)
            ->orderByDesc('sequence')->first();

        if ($snapshot === null || ! in_array($snapshot->status, [PlatformEscrowCoverage::Covered->value, PlatformEscrowCoverage::Settling->value], true)
            || $snapshot->created_at < now()->subMinutes(MaintenanceLimits::ESCROW_BALANCE_MAXIMUM_AGE_MINUTES)->toDateTimeString()) {
            return false;
        }

        $held = $this->heldAmounts()[$currency] ?? 0;

        return (int) $snapshot->available_minor + (int) $snapshot->pending_minor + (int) $snapshot->reserve_minor >= $held;
    }

    public function latestForAdministrator(User $actor, int $perPage): CursorPaginator
    {
        if (! $this->permissions->hasPermission($actor, PlatformPermission::FinanceRead)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::FinanceRead->value);
        }

        return DB::table('platform_escrow_balance_snapshots')->orderByDesc('sequence')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
