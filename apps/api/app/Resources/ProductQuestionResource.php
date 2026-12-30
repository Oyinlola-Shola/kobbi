<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\ProductQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $question = $this->resource;
        assert($question instanceof ProductQuestion);

        return ['id' => $question->id, 'productId' => $question->product_id, 'question' => $question->question,
            'status' => $question->status->value, 'answer' => $question->answer, 'answeredAt' => $question->answered_at, 'createdAt' => $question->created_at];
    }
}
