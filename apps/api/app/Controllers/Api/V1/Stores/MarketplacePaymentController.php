<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Payments\Queries\GetMarketplacePaymentQuery;
use App\Resources\MarketplacePaymentResource;
use App\Services\Payments\Commands\InitializeMarketplacePaymentCommand;
use App\Validators\OwnAccountRequest;
use App\Validators\PaymentInitializationRequest;

final class MarketplacePaymentController extends Controller
{
    public function store(PaymentInitializationRequest $request, InitializeMarketplacePaymentCommand $command): MarketplacePaymentResource
    {
        return new MarketplacePaymentResource($command->initializeMarketplacePayment($request->authenticatedUser(),
            $request->validated('orderId'), $request->validated('idempotencyKey')));
    }

    public function show(OwnAccountRequest $request, string $paymentId, GetMarketplacePaymentQuery $query): MarketplacePaymentResource
    {
        return new MarketplacePaymentResource($query->getMarketplacePayment($request->authenticatedUser(), $paymentId));
    }
}
