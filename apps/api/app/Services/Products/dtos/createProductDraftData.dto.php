<?php

declare(strict_types=1);

namespace App\Services\Products\Dtos;

use App\Types\Money;

final readonly class CreateProductDraftData
{
    public function __construct(
        public string $name,
        public string $description,
        public Money $price,
        public int $quantity,
        public ?string $categoryId,
        public ?string $brandId,
        public array $photoMediaFileIds,
        public array $attributes = [],
    ) {
    }
}
