<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\StoreConversationResource;
use App\Services\Conversations\Commands\StartStoreConversationCommand;
use App\Validators\OwnAccountRequest;

final class StoreConversationController extends Controller
{
    public function store(string $storeSlug, OwnAccountRequest $request, StartStoreConversationCommand $command): StoreConversationResource
    {
        return new StoreConversationResource($command->startStoreConversation($request->authenticatedUser(), $storeSlug));
    }
}
