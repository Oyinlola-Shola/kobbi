<?php

declare(strict_types=1);

namespace App\Services\UserAddresses\Commands;

use App\Interfaces\UserAddressRepositoryInterface;

final readonly class DeleteUserAddressCommand
{
    public function __construct(private UserAddressRepositoryInterface $addresses)
    {
    }

    public function deleteUserAddress(string $userId, string $addressId): void
    {
        $this->addresses->deleteUserAddress($userId, $addressId);
    }
}
