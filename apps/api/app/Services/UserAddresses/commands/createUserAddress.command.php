<?php

declare(strict_types=1);

namespace App\Services\UserAddresses\Commands;

use App\Interfaces\UserAddressRepositoryInterface;
use App\Models\UserAddress;
use App\Services\UserAddresses\Dtos\UserAddressData;

final readonly class CreateUserAddressCommand
{
    public function __construct(private UserAddressRepositoryInterface $addresses)
    {
    }

    public function createUserAddress(string $userId, UserAddressData $data): UserAddress
    {
        return $this->addresses->createUserAddress($userId, $data);
    }
}
