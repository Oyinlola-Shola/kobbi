<?php

declare(strict_types=1);

namespace App\Services\Stores\Dtos;

final readonly class CreateStoreData
{
    public string $name;

    public function __construct(string $name)
    {
        $this->name = trim($name);
    }
}
