<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\UserAddress;
use App\Services\UserAddresses\Dtos\UserAddressData;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface UserAddressRepositoryInterface
{
    public function listUserAddresses(string $userId, int $perPage): CursorPaginator;

    public function createUserAddress(string $userId, UserAddressData $data): UserAddress;

    public function updateUserAddress(string $userId, string $addressId, UserAddressData $data): UserAddress;

    public function deleteUserAddress(string $userId, string $addressId): void;
}
