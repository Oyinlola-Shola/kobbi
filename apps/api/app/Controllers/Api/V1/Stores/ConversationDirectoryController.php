<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\StoreConversationResource;
use App\Services\Conversations\Queries\GetConversationQuery;
use App\Services\Conversations\Queries\ListConversationsQuery;
use App\Services\Conversations\Queries\ListStoreConversationsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class ConversationDirectoryController extends Controller
{
    public function index(OwnAccountRequest $request, ListConversationsQuery $query): JsonResponse
    {
        $page = $query->listConversations($request->authenticatedUser(), $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return $this->page($page->items(), $page->nextCursor()?->encode(), $request);
    }

    public function show(OwnAccountRequest $request, string $conversationId, GetConversationQuery $query): StoreConversationResource
    {
        return new StoreConversationResource($query->getConversation($request->authenticatedUser(), $conversationId));
    }

    public function storeIndex(OwnAccountRequest $request, string $storeId, ListStoreConversationsQuery $query): JsonResponse
    {
        $page = $query->listStoreConversations($request->authenticatedUser(), $storeId, $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return $this->page($page->items(), $page->nextCursor()?->encode(), $request);
    }

    private function page(array $items, ?string $cursor, OwnAccountRequest $request): JsonResponse
    {
        return response()->json(['data' => StoreConversationResource::collection(collect($items))->resolve($request), 'nextCursor' => $cursor]);
    }
}
