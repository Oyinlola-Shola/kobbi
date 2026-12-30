<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\ConversationMessageResource;
use App\Validators\ConversationReadCursorRequest;
use App\Services\Conversations\Commands\MarkConversationReadCommand;
use App\Services\Conversations\Commands\MarkConversationDeliveredCommand;
use App\Services\Conversations\Commands\SendConversationMessageCommand;
use App\Services\Conversations\Queries\ListConversationMessagesQuery;
use App\Validators\ConversationMessageRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class ConversationMessageController extends Controller
{
    public function index(OwnAccountRequest $request, string $conversationId, ListConversationMessagesQuery $query): JsonResponse
    {
        $messages = $query->listConversationMessages($request->authenticatedUser(), $conversationId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE));

        return response()->json(['data' => ConversationMessageResource::collection(collect($messages->items()))->resolve($request), 'nextCursor' => $messages->nextCursor()?->encode()]);
    }

    public function store(ConversationMessageRequest $request, string $conversationId, SendConversationMessageCommand $command): JsonResponse
    {
        $message = $command->sendConversationMessage($request->authenticatedUser(), $conversationId, $request->validated('body'), $request->validated('clientMessageId'));

        return response()->json(['data' => (new ConversationMessageResource($message))->resolve($request)], 201);
    }

    public function deliveryCursor(ConversationReadCursorRequest $request, string $conversationId, MarkConversationDeliveredCommand $command): JsonResponse
    {
        $cursor = $command->markConversationDelivered($request->authenticatedUser(), $conversationId, $request->validated('messageId'));

        return response()->json(['data' => ['messageId' => $cursor->message_id]]);
    }

    public function readCursor(ConversationReadCursorRequest $request, string $conversationId, MarkConversationReadCommand $command): JsonResponse
    {
        $cursor = $command->markConversationRead($request->authenticatedUser(), $conversationId, $request->validated('messageId'));

        return response()->json(['data' => ['messageId' => $cursor->message_id]]);
    }

    public function read(OwnAccountRequest $request, string $conversationId, string $messageId, MarkConversationReadCommand $command): JsonResponse
    {
        $cursor = $command->markConversationRead($request->authenticatedUser(), $conversationId, $messageId);

        return response()->json(['data' => ['messageId' => $cursor->message_id]]);
    }
}
