<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\AdvertisingCampaignStatus;
use App\Enums\PlatformPermission;
use App\Enums\StorePermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentAdvertisingCampaignRepository implements AdvertisingCampaignRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private PlatformAccessRepositoryInterface $platform) {}

    public function listStore(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage);

        return $this->page(AdvertisingCampaign::query()->where('store_id', $storeId), $perPage);
    }

    public function getStore(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage);

        return AdvertisingCampaign::query()->where('store_id', $storeId)->whereKey($id)->firstOrFail();
    }

    public function save(User $actor, string $storeId, ?string $id, array $input): AdvertisingCampaign
    {
        return DB::transaction(function () use ($actor, $storeId, $id, $input): AdvertisingCampaign {
            $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage, true);
            PublicCatalogueProducts::eligible()->where('store_id', $storeId)->whereKey($input['productId'])
                ->whereHas('variants', fn ($query) => $query->where('currency', $input['currency']))->firstOrFail();
            $campaign = $id === null ? new AdvertisingCampaign() : AdvertisingCampaign::query()
                ->where('store_id', $storeId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($id !== null && ($campaign->funded_minor > 0 || $this->hasPendingCheckout($id))) {
                throw new RequestConflictException();
            }
            $campaign->fill(['store_id' => $storeId, 'product_id' => $input['productId'], 'name' => $input['name'],
                'budget_minor' => $input['budgetMinor'], 'currency' => $input['currency'], 'status' => AdvertisingCampaignStatus::Pending,
                'review_reason' => null, 'reviewed_by' => null])->save();

            return $campaign;
        });
    }

    public function pause(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return DB::transaction(function () use ($actor, $storeId, $id): AdvertisingCampaign {
            $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage, true);
            $campaign = AdvertisingCampaign::query()->where('store_id', $storeId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($this->hasPendingCheckout($id)) {
                throw new RequestConflictException();
            }
            $campaign->fill(['status' => AdvertisingCampaignStatus::Paused])->save();

            return $campaign;
        });
    }

    public function resume(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return DB::transaction(function () use ($actor, $storeId, $id): AdvertisingCampaign {
            $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage, true);
            $campaign = AdvertisingCampaign::query()->where('store_id', $storeId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($campaign->status !== AdvertisingCampaignStatus::Paused || ! DB::table('advertising_checkout_payments')
                ->where('campaign_id', $id)->where('status', 'paid')->exists()) {
                throw new RequestConflictException();
            }
            PublicCatalogueProducts::eligible()->where('store_id', $storeId)->whereKey($campaign->product_id)->firstOrFail();
            $campaign->fill(['status' => AdvertisingCampaignStatus::Approved])->save();

            return $campaign;
        });
    }

    public function moderationQueue(User $actor, int $perPage): CursorPaginator
    {
        $this->authorizeReview($actor);

        return $this->page(AdvertisingCampaign::query()->where('status', AdvertisingCampaignStatus::Pending), $perPage);
    }

    public function moderate(User $actor, string $id, AdvertisingCampaignStatus $status, string $reason): AdvertisingCampaign
    {
        $this->authorizeReview($actor);

        return DB::transaction(function () use ($actor, $id, $status, $reason): AdvertisingCampaign {
            $campaign = AdvertisingCampaign::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($campaign->status !== AdvertisingCampaignStatus::Pending
                || ! in_array($status, [AdvertisingCampaignStatus::Approved, AdvertisingCampaignStatus::Rejected], true)) {
                throw new RequestConflictException();
            }
            if ($status === AdvertisingCampaignStatus::Approved) {
                PublicCatalogueProducts::eligible()->where('store_id', $campaign->store_id)->whereKey($campaign->product_id)->firstOrFail();
            }
            $campaign->fill(['status' => $status, 'review_reason' => $reason, 'reviewed_by' => $actor->id])->save();
            PlatformAdminAuditLog::query()->create(['actor_user_id' => $actor->id, 'action' => 'advertising.'.$status->value.':'.$id,
                'reason' => $reason, 'created_at' => now()]);

            return $campaign;
        });
    }

    private function hasPendingCheckout(string $campaign): bool
    {
        return DB::table('advertising_checkout_payments')->where('campaign_id', $campaign)
            ->whereIn('status', ['initializing', 'pending'])->exists();
    }

    private function authorizeReview(User $actor): void
    {
        if (! $this->platform->hasPermission($actor, PlatformPermission::AdvertisingReview)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::AdvertisingReview->value);
        }
    }

    private function page($query, int $perPage): CursorPaginator
    {
        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
