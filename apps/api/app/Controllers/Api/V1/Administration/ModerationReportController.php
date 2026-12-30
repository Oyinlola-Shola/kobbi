<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\ModerationDecision;
use App\Services\Administration\Commands\DecideModerationReportCommand;
use App\Services\Administration\Queries\ListModerationReportsQuery;
use App\Validators\AdministrationPageRequest;
use App\Validators\ModerationDecisionRequest;
use Illuminate\Http\JsonResponse;

final class ModerationReportController extends Controller
{
    public function index(AdministrationPageRequest $request, ListModerationReportsQuery $query): JsonResponse
    {
        return response()->json($query->listModerationReports($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function decide(ModerationDecisionRequest $request, string $reportId, DecideModerationReportCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->decideModerationReport($request->authenticatedUser(), $reportId,
            ModerationDecision::from($request->validated('decision')), $request->validated('reason'))]);
    }
}
