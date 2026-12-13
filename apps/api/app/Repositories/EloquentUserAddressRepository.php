<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\UserAddressRepositoryInterface;
use App\Mappers\UserAccountMapper;
use App\Models\UserAddress;
use App\Services\UserAddresses\Dtos\UserAddressData;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final class EloquentUserAddressRepository implements UserAddressRepositoryInterface
{
    public function __construct(private readonly UserAccountMapper $mapper)
    {
    }

    public function listUserAddresses(string $userId, int $perPage): CursorPaginator
    {
        return UserAddress::query()->where('user_id', $userId)
            ->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate($perPage);
    }

    public function createUserAddress(string $userId, UserAddressData $data): UserAddress
    {
        return UserAddress::query()->create(['user_id' => $userId, ...$this->mapper->toAddressDatabaseAttributes($data)]);
    }

    public function updateUserAddress(string $userId, string $addressId, UserAddressData $data): UserAddress
    {
        return DB::transaction(function () use ($userId, $addressId, $data): UserAddress {
            $address = $this->findUserAddressForUpdate($userId, $addressId);
            $address->fill($this->mapper->toAddressDatabaseAttributes($data));
            $address->save();

            return $address;
        });
    }

    public function deleteUserAddress(string $userId, string $addressId): void
    {
        DB::transaction(function () use ($userId, $addressId): void {
            $this->findUserAddressForUpdate($userId, $addressId)->delete();
        });
    }

    private function findUserAddressForUpdate(string $userId, string $addressId): UserAddress
    {
        return UserAddress::query()->where('user_id', $userId)->lockForUpdate()->findOrFail($addressId);
    }
}
