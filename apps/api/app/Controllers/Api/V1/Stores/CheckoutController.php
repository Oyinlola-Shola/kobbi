<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\MarketplaceOrderResource;
use App\Services\Checkouts\Commands\CreateCheckoutCommand;
use App\Types\CheckoutSelection;
use App\Validators\CheckoutRequest;

final class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CreateCheckoutCommand $command): MarketplaceOrderResource
    {
        $selection = new CheckoutSelection($request->validated('cartId'), $request->validated('addressId'),
            $request->validated('deliveryOptionId'), $request->validated('idempotencyKey'));

        return new MarketplaceOrderResource($command->createCheckout($request->authenticatedUser(), $selection));
    }
}
