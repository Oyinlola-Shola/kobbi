<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Conversations\Commands\BlockConversationCommand;
use App\Services\Conversations\Commands\ReportConversationCommand;
use App\Validators\ConversationReportRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class ConversationSupportController extends Controller
{
    public function report(ConversationReportRequest $request, string $conversationId, ReportConversationCommand $command): JsonResponse
    {
        $result = $command->reportConversation($request->authenticatedUser(), $conversationId,
            $request->validated('messageId'), $request->validated('reason'));

        return response()->json(['data' => $result], 201);
    }

    public function block(OwnAccountRequest $request, string $conversationId, BlockConversationCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->blockConversation($request->authenticatedUser(), $conversationId)]);
    }
}
