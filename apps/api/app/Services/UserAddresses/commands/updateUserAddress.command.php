<?php

declare(strict_types=1);

namespace App\Services\UserAddresses\Commands;

use App\Interfaces\UserAddressRepositoryInterface;
use App\Models\UserAddress;
use App\Services\UserAddresses\Dtos\UserAddressData;

final readonly class UpdateUserAddressCommand
{
    public function __construct(private UserAddressRepositoryInterface $addresses)
    {
    }

    public function updateUserAddress(string $userId, string $addressId, UserAddressData $data): UserAddress
    {
        return $this->addresses->updateUserAddress($userId, $addressId, $data);
    }
}
