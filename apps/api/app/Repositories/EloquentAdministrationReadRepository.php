<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\PlatformPermission;
use App\Enums\PlatformRole;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\LedgerTransaction;
use App\Models\PlatformAdminAuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final readonly class EloquentAdministrationReadRepository implements AdministrationReadRepositoryInterface
{
    public function __construct(private PlatformAccessRepositoryInterface $permissions) {}

    public function access(User $actor): array
    {
        if (! in_array($actor->platform_role, [PlatformRole::Admin, PlatformRole::Superadmin], true)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::UsersInspect->value);
        }

        return array_values(array_map(fn ($permission) => $permission->value, array_filter(
            PlatformPermission::cases(), fn ($permission) => $this->permissions->hasPermission($actor, $permission),
        )));
    }

    public function dashboard(User $actor): array
    {
        $permissions = $this->access($actor);
        if ($permissions === []) {
            throw new PlatformPermissionRequiredException(PlatformPermission::UsersInspect->value);
        }
        $metrics = [];
        if (in_array(PlatformPermission::UsersInspect->value, $permissions, true)) {
            $metrics['users'] = User::query()->count();
        }
        if (in_array(PlatformPermission::StoresInspect->value, $permissions, true)) {
            $metrics['stores'] = Store::query()->count();
        }
        if (in_array(PlatformPermission::FinanceRead->value, $permissions, true)) {
            $metrics['postedLedgerTransactions'] = LedgerTransaction::query()->whereNotNull('posted_at')->count();
        }

        return ['permissions' => $permissions, 'metrics' => $metrics];
    }

    public function users(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor, PlatformPermission::UsersInspect);

        return $this->page(User::query(), $perPage);
    }

    public function user(User $actor, string $userId): User
    {
        $this->authorize($actor, PlatformPermission::UsersInspect);

        return User::query()->whereKey($userId)->firstOrFail();
    }

    public function stores(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor, PlatformPermission::StoresInspect);

        return $this->page(Store::query(), $perPage);
    }

    public function store(User $actor, string $storeId): Store
    {
        $this->authorize($actor, PlatformPermission::StoresInspect);

        return Store::query()->whereKey($storeId)->firstOrFail();
    }

    public function ledgerTransactions(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor, PlatformPermission::FinanceRead);

        return $this->page(LedgerTransaction::query()->whereNotNull('posted_at'), $perPage);
    }

    public function reconciliation(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor, PlatformPermission::FinanceRead);

        return DB::table('payment_webhook_events')->where(function ($query): void {
            $query->whereIn('status', ['pending', 'review'])
                ->orWhere(function ($disputes): void {
                    $disputes->where('type', 'like', 'dispute.%')
                        ->where(fn ($status) => $status->whereNull('verified_dispute_status')->orWhere('verified_dispute_status', '<>', 'won'));
                });
        })
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function auditLogs(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor, PlatformPermission::AuditRead);

        return $this->page(PlatformAdminAuditLog::query(), $perPage);
    }

    private function authorize(User $actor, PlatformPermission $permission): void
    {
        if (! $this->permissions->hasPermission($actor, $permission)) {
            throw new PlatformPermissionRequiredException($permission->value);
        }
    }

    private function page(Builder $query, int $perPage): CursorPaginator
    {
        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
