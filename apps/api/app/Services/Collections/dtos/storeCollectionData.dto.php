<?php

declare(strict_types=1);

namespace App\Services\Collections\Dtos;

final readonly class StoreCollectionData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public array $productIds,
    ) {
    }
}
