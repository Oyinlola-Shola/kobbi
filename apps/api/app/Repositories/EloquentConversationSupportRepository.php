<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\ConversationSupportStatus;
use App\Enums\ModerationDecision;
use App\Errors\RequestConflictException;
use App\Models\PlatformAdminAuditLog;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\ConversationMessage;
use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class EloquentConversationSupportRepository implements ConversationSupportRepositoryInterface
{
    public function __construct(private ConversationMessageRepositoryInterface $conversations, private PlatformAccessRepositoryInterface $permissions) {}

    public function listReports(User $user, int $perPage): array
    {
        $this->authorizeModeration($user);
        $page = DB::table('conversation_reports')->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
        $items = [];
        foreach ($page->items() as $report) {
            $decision = DB::table('conversation_report_decisions')->where('report_id', $report->id)->first();
            $items[] = ['id' => $report->id, 'reporterUserId' => $report->reporter_user_id,
                'messageId' => $report->message_id, 'reason' => $report->reason, 'createdAt' => $report->created_at,
                'decision' => $decision?->decision];
        }

        return ['data' => $items, 'nextCursor' => $page->nextCursor()?->encode()];
    }

    public function decideReport(User $user, string $reportId, ModerationDecision $decision, string $reason): array
    {
        return DB::transaction(function () use ($user, $reportId, $decision, $reason): array {
            $this->authorizeModeration($user);
            $report = DB::table('conversation_reports')->where('id', $reportId)->lockForUpdate()->firstOrFail();
            if (DB::table('conversation_report_decisions')->where('report_id', $reportId)->exists()) {
                throw new RequestConflictException();
            }
            DB::table('conversation_report_decisions')->insert(['id' => (string) Str::uuid(), 'report_id' => $reportId,
                'actor_user_id' => $user->id, 'decision' => $decision->value, 'reason' => $reason, 'created_at' => now()]);
            PlatformAdminAuditLog::query()->create(['actor_user_id' => $user->id, 'subject_user_id' => $report->reporter_user_id,
                'action' => 'conversation.report.'.$decision->value.':'.$reportId, 'reason' => $reason, 'created_at' => now()]);

            return ['reportId' => $reportId, 'decision' => $decision->value];
        });
    }

    public function report(User $user, string $conversationId, ?string $messageId, string $reason): array
    {
        return DB::transaction(function () use ($user, $conversationId, $messageId, $reason): array {
            $this->lockConversation($conversationId);
            $this->conversations->getConversation($user, $conversationId);
            if ($messageId !== null) {
                ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($messageId)->firstOrFail();
            }
            $case = $this->supportCase($conversationId);
            if ($case->status === ConversationSupportStatus::Resolved->value) {
                DB::table('conversation_support_cases')->where('id', $case->id)->update(['status' => 'open', 'updated_at' => now()]);
            }
            $id = (string) Str::uuid();
            DB::table('conversation_reports')->insert(['id' => $id, 'case_id' => $case->id,
                'reporter_user_id' => $user->id, 'message_id' => $messageId, 'reason' => $reason, 'created_at' => now()]);

            return ['id' => $id, 'status' => 'open'];
        });
    }

    public function block(User $user, string $conversationId): array
    {
        return DB::transaction(function () use ($user, $conversationId): array {
            $this->lockConversation($conversationId);
            $this->conversations->getConversation($user, $conversationId);
            DB::table('conversation_blocks')->insertOrIgnore(['id' => (string) Str::uuid(),
                'conversation_id' => $conversationId, 'user_id' => $user->id, 'created_at' => now()]);

            return ['conversationId' => $conversationId, 'blocked' => true];
        });
    }

    public function listCases(User $user, int $perPage): array
    {
        $this->authorize($user);
        $page = DB::table('conversation_support_cases')->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
        $items = [];
        foreach ($page->items() as $case) {
            $items[] = ['conversationId' => $case->conversation_id, 'assignedUserId' => $case->assigned_user_id,
                'status' => $case->status, 'reports' => $this->reports($case->id), 'events' => $this->events($case->id)];
        }

        return ['data' => $items, 'nextCursor' => $page->nextCursor()?->encode()];
    }

    public function assign(User $user, string $conversationId, string $assigneeId, string $reason): array
    {
        return DB::transaction(function () use ($user, $conversationId, $assigneeId, $reason): array {
            $this->authorize($user);
            $this->lockConversation($conversationId);
            $assignee = User::query()->whereKey($assigneeId)->firstOrFail();
            $this->authorize($assignee);
            $case = $this->supportCase($conversationId);
            DB::table('conversation_support_cases')->where('id', $case->id)
                ->update(['assigned_user_id' => $assigneeId, 'updated_at' => now()]);
            $this->event($case->id, $user, 'assignment', $reason);

            return ['conversationId' => $conversationId, 'assignedUserId' => $assigneeId];
        });
    }

    public function escalate(User $user, string $conversationId, string $reason): array
    {
        return $this->changeStatus($user, $conversationId, ConversationSupportStatus::Escalated, $reason);
    }

    public function changeStatus(User $user, string $conversationId, ConversationSupportStatus $status, string $reason): array
    {
        return DB::transaction(function () use ($user, $conversationId, $status, $reason): array {
            $this->authorize($user);
            $this->lockConversation($conversationId);
            $case = $this->supportCase($conversationId);
            DB::table('conversation_support_cases')->where('id', $case->id)->update(['status' => $status->value, 'updated_at' => now()]);
            $this->event($case->id, $user, 'status:'.$status->value, $reason);

            return ['conversationId' => $conversationId, 'status' => $status->value];
        });
    }

    public function note(User $user, string $conversationId, string $reason): array
    {
        return DB::transaction(function () use ($user, $conversationId, $reason): array {
            $this->authorize($user);
            $this->lockConversation($conversationId);
            $case = $this->supportCase($conversationId);
            $id = $this->event($case->id, $user, 'note', $reason);

            return ['id' => $id, 'conversationId' => $conversationId];
        });
    }

    private function reports(string $caseId): array
    {
        return DB::table('conversation_reports')->where('case_id', $caseId)->orderBy('created_at')->get()
            ->map(fn ($report) => ['id' => $report->id, 'reporterUserId' => $report->reporter_user_id,
                'messageId' => $report->message_id, 'reason' => $report->reason, 'createdAt' => $report->created_at])->all();
    }

    private function events(string $caseId): array
    {
        return DB::table('conversation_support_events')->where('case_id', $caseId)->orderBy('created_at')->get()
            ->map(fn ($event) => ['id' => $event->id, 'actorUserId' => $event->actor_user_id,
                'action' => $event->action, 'reason' => $event->reason, 'createdAt' => $event->created_at])->all();
    }

    private function authorizeModeration(User $user): void
    {
        if (! $this->permissions->hasPermission($user, PlatformPermission::ModerationManage)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::ModerationManage->value);
        }
    }

    private function authorize(User $user): void
    {
        if (! $this->permissions->hasPermission($user, PlatformPermission::SupportReply)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::SupportReply->value);
        }
    }

    private function lockConversation(string $id): void
    {
        StoreConversation::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function supportCase(string $conversationId): object
    {
        $case = DB::table('conversation_support_cases')->where('conversation_id', $conversationId)->first();
        if ($case !== null) {
            return $case;
        }
        DB::table('conversation_support_cases')->insert(['id' => (string) Str::uuid(), 'conversation_id' => $conversationId,
            'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('conversation_support_cases')->where('conversation_id', $conversationId)->first();
    }

    private function event(string $caseId, User $user, string $action, string $reason): string
    {
        $id = (string) Str::uuid();
        DB::table('conversation_support_events')->insert(['id' => $id, 'case_id' => $caseId,
            'actor_user_id' => $user->id, 'action' => $action, 'reason' => $reason, 'created_at' => now()]);

        return $id;
    }
}
