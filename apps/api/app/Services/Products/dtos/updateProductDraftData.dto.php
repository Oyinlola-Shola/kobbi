<?php

declare(strict_types=1);

namespace App\Services\Products\Dtos;

use App\Types\Money;

final readonly class UpdateProductDraftData
{
    public function __construct(
        public string $name,
        public string $description,
        public Money $price,
        public int $quantity,
        public ?string $quantityChangeReason,
        public ?array $photoMediaFileIds = null,
        public ?array $attributes = null,
        public ?string $categoryId = null,
        public ?string $brandId = null,
        public bool $categoryIdProvided = false,
        public bool $brandIdProvided = false,
    ) {
    }
}
