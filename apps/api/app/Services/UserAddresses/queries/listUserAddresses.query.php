<?php

declare(strict_types=1);

namespace App\Services\UserAddresses\Queries;

use App\Constants\UserAccountLimits;
use App\Constants\PaginationLimits;
use App\Interfaces\UserAddressRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListUserAddressesQuery
{
    public function __construct(private UserAddressRepositoryInterface $addresses)
    {
    }

    public function listUserAddresses(string $userId, int $perPage = UserAccountLimits::DEFAULT_ADDRESS_PAGE_SIZE): CursorPaginator
    {
        return $this->addresses->listUserAddresses($userId, min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
