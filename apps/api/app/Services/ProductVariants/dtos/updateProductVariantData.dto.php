<?php

declare(strict_types=1);

namespace App\Services\ProductVariants\Dtos;

use App\Types\Money;

final readonly class UpdateProductVariantData
{
    public function __construct(
        public string $name,
        public ?string $sku,
        public Money $price,
        public int $quantity,
        public ?string $quantityChangeReason,
        public ?int $compareAtPriceMinor = null,
    ) {
    }
}
