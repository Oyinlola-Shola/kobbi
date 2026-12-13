<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Constants\UserAccountLimits;
use App\Controllers\Controller;
use App\Resources\UserAddressResource;
use App\Resources\UserAddressCollection;
use App\Services\UserAddresses\Commands\CreateUserAddressCommand;
use App\Services\UserAddresses\Commands\DeleteUserAddressCommand;
use App\Services\UserAddresses\Commands\UpdateUserAddressCommand;
use App\Services\UserAddresses\Dtos\UserAddressData;
use App\Services\UserAddresses\Queries\ListUserAddressesQuery;
use App\Validators\ListUserAddressesRequest;
use App\Validators\OwnAccountRequest;
use App\Validators\SaveUserAddressRequest;
use Illuminate\Http\Response;

final class UserAddressController extends Controller
{
    public function index(ListUserAddressesRequest $request, ListUserAddressesQuery $query): UserAddressCollection
    {
        return new UserAddressCollection($query->listUserAddresses(
            $request->authenticatedUser()->id,
            $request->integer('perPage', UserAccountLimits::DEFAULT_ADDRESS_PAGE_SIZE),
        ));
    }

    public function store(SaveUserAddressRequest $request, CreateUserAddressCommand $command): UserAddressResource
    {
        return new UserAddressResource($command->createUserAddress(
            $request->authenticatedUser()->id,
            new UserAddressData($request->validated()),
        ));
    }

    public function update(SaveUserAddressRequest $request, string $addressId, UpdateUserAddressCommand $command): UserAddressResource
    {
        return new UserAddressResource($command->updateUserAddress(
            $request->authenticatedUser()->id,
            $addressId,
            new UserAddressData($request->validated()),
        ));
    }

    public function destroy(OwnAccountRequest $request, string $addressId, DeleteUserAddressCommand $command): Response
    {
        $command->deleteUserAddress($request->authenticatedUser()->id, $addressId);

        return response()->noContent();
    }
}
