<?php

declare(strict_types=1);

namespace App\Services\UserAddresses\Dtos;

final readonly class UserAddressData
{
    public function __construct(public array $fields)
    {
    }
}
