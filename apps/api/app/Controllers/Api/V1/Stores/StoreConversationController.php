<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\StoreConversationResource;
use App\Services\Conversations\Commands\StartStoreConversationCommand;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class StoreConversationController extends Controller
{
    public function store(string $storeSlug, OwnAccountRequest $request, StartStoreConversationCommand $command): JsonResponse
    {
        $conversation = $command->startStoreConversation($request->authenticatedUser(), $storeSlug);

        return response()->json(['data' => (new StoreConversationResource($conversation))->resolve($request)]);
    }
}
