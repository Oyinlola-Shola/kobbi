<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\ConversationSupportStatus;
use App\Services\Conversations\Commands\AssignSupportConversationCommand;
use App\Services\Conversations\Commands\ChangeSupportConversationStatusCommand;
use App\Services\Conversations\Commands\EscalateSupportConversationCommand;
use App\Services\Conversations\Commands\NoteSupportConversationCommand;
use App\Services\Conversations\Queries\ListSupportConversationsQuery;
use App\Validators\AdministrationPageRequest;
use App\Validators\SupportAssignmentRequest;
use App\Validators\SupportReasonRequest;
use App\Validators\SupportStatusRequest;
use Illuminate\Http\JsonResponse;

final class SupportController extends Controller
{
    public function index(AdministrationPageRequest $request, ListSupportConversationsQuery $query): JsonResponse
    {
        return response()->json($query->listSupportConversations($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function assign(SupportAssignmentRequest $request, string $conversationId, AssignSupportConversationCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->assignSupportConversation($request->authenticatedUser(), $conversationId,
            $request->validated('assigneeId'), $request->validated('reason'))]);
    }

    public function escalate(SupportReasonRequest $request, string $conversationId, EscalateSupportConversationCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->escalateSupportConversation($request->authenticatedUser(), $conversationId,
            $request->validated('reason'))]);
    }

    public function status(SupportStatusRequest $request, string $conversationId, ChangeSupportConversationStatusCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->changeSupportConversationStatus($request->authenticatedUser(), $conversationId,
            ConversationSupportStatus::from($request->validated('status')), $request->validated('reason'))]);
    }

    public function note(SupportReasonRequest $request, string $conversationId, NoteSupportConversationCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->noteSupportConversation($request->authenticatedUser(), $conversationId,
            $request->validated('reason'))], 201);
    }
}
