<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\ConversationSupportStatus;
use App\Enums\ModerationDecision;
use App\Models\User;

interface ConversationSupportRepositoryInterface
{
    public function listReports(User $user, int $perPage): array;

    public function decideReport(User $user, string $reportId, ModerationDecision $decision, string $reason): array;

    public function report(User $user, string $conversationId, ?string $messageId, string $reason): array;

    public function block(User $user, string $conversationId): array;

    public function listCases(User $user, int $perPage): array;

    public function assign(User $user, string $conversationId, string $assigneeId, string $reason): array;

    public function escalate(User $user, string $conversationId, string $reason): array;

    public function changeStatus(User $user, string $conversationId, ConversationSupportStatus $status, string $reason): array;

    public function note(User $user, string $conversationId, string $reason): array;
}
