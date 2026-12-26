<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Enums\ModerationDecision;
use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class DecideModerationReportCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function decideModerationReport(User $user, string $reportId, ModerationDecision $decision, string $reason): array
    {
        return $this->repository->decideReport($user, $reportId, $decision, $reason);
    }
}
