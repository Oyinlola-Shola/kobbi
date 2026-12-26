<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StorePublicationStatus;
use App\Interfaces\StoreConversationRepositoryInterface;
use App\Models\Store;
use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentStoreConversationRepository implements StoreConversationRepositoryInterface
{
    public function startOrReopen(User $customer, string $storeSlug): StoreConversation
    {
        return DB::transaction(function () use ($customer, $storeSlug): StoreConversation {
            $store = PublicStoreVisibility::apply(Store::query())->where('slug', $storeSlug)
                ->where('publication_status', StorePublicationStatus::Published->value)->lockForUpdate()->firstOrFail();
            $conversation = StoreConversation::query()->firstOrCreate([
                'store_id' => $store->id, 'customer_user_id' => $customer->id,
            ]);

            return ConversationSummaries::forUser($customer)->whereKey($conversation->id)->firstOrFail();
        });
    }
}
