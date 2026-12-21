<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\StoreConversation;
use App\Models\User;

interface StoreConversationRepositoryInterface
{
    public function startOrReopen(User $customer, string $storeSlug): StoreConversation;
}
