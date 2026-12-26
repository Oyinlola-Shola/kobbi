<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\ProductQuestionStatus;
use App\Resources\ProductQuestionResource;
use App\Services\Products\Commands\ModerateProductQuestionCommand;
use App\Services\Products\Queries\ListPendingProductQuestionsQuery;
use App\Validators\AdministrationPageRequest;
use App\Validators\ProductQuestionModerationRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductQuestionModerationController extends Controller
{
    public function index(AdministrationPageRequest $request, ListPendingProductQuestionsQuery $query): AnonymousResourceCollection
    {
        return ProductQuestionResource::collection($query->listPendingProductQuestions($request->authenticatedUser(),
            (int) $request->validated('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function decide(ProductQuestionModerationRequest $request, string $questionId, ModerateProductQuestionCommand $command): ProductQuestionResource
    {
        return new ProductQuestionResource($command->moderateProductQuestion($request->authenticatedUser(), $questionId,
            ProductQuestionStatus::from($request->validated('status')), $request->validated('reason')));
    }
}
