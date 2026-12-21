<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Payments;

use App\Controllers\Controller;
use App\Services\Payments\Commands\ReceivePaymentWebhookCommand;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PaymentWebhookController extends Controller
{
    public function store(Request $request, ReceivePaymentWebhookCommand $command): Response
    {
        $command->receivePaymentWebhook($request->getContent(), $request->headers->all());

        return response()->noContent();
    }
}
