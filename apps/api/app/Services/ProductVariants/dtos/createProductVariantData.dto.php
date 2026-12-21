<?php

declare(strict_types=1);

namespace App\Services\ProductVariants\Dtos;

use App\Types\Money;

final readonly class CreateProductVariantData
{
    public function __construct(
        public string $name,
        public ?string $sku,
        public Money $price,
        public int $quantity,
        public ?int $compareAtPriceMinor = null,
    ) {
    }
}
