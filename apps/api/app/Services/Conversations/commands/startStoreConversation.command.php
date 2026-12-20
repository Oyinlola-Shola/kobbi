<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\StoreConversationRepositoryInterface;
use App\Models\StoreConversation;
use App\Models\User;

final readonly class StartStoreConversationCommand
{
    public function __construct(private StoreConversationRepositoryInterface $repository)
    {
    }

    public function startStoreConversation(User $customer, string $storeSlug): StoreConversation
    {
        return $this->repository->startOrReopen($customer, $storeSlug);
    }
}
