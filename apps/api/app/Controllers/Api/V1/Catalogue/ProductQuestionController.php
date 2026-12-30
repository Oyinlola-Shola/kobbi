<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Services\Products\Commands\AnswerProductQuestionByProductCommand;
use App\Resources\ProductQuestionResource;
use App\Services\Products\Commands\AnswerProductQuestionCommand;
use App\Services\Products\Commands\AskProductQuestionCommand;
use App\Services\Products\Queries\ListProductQuestionsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\ProductQuestionRequest;
use App\Validators\ProductAnswerRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductQuestionController extends Controller
{
    public function index(Request $request, string $productId, ListProductQuestionsQuery $query): AnonymousResourceCollection
    {
        return ProductQuestionResource::collection($query->listProductQuestions($productId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function ask(ProductQuestionRequest $request, string $productId, AskProductQuestionCommand $command): ProductQuestionResource
    {
        return new ProductQuestionResource($command->askProductQuestion($request->authenticatedUser(), $productId, $request->validated('question')));
    }

    public function answerForProduct(ProductAnswerRequest $request, string $productId, string $questionId, AnswerProductQuestionByProductCommand $command): ProductQuestionResource
    {
        return new ProductQuestionResource($command->answerProductQuestionByProduct($request->authenticatedUser(),
            $productId, $questionId, $request->validated('answer')));
    }

    public function answer(ProductAnswerRequest $request, string $storeId, string $productId, string $questionId, AnswerProductQuestionCommand $command): ProductQuestionResource
    {
        return new ProductQuestionResource($command->answerProductQuestion($request->authenticatedUser(), $storeId,
            $productId, $questionId, $request->validated('answer')));
    }
}
