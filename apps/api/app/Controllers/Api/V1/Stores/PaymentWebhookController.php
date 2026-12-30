<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaymentProviderConstants;
use App\Controllers\Controller;
use App\Services\Payments\Commands\ReceivePaymentWebhookCommand;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PaymentWebhookController extends Controller
{
    public function store(Request $request, ReceivePaymentWebhookCommand $command): Response
    {
        $body = $request->getContent();
        abort_if(strlen($body) > PaymentProviderConstants::MAXIMUM_WEBHOOK_BYTES, 413);
        $command->receivePaymentWebhook($body, $request->headers->all());

        return response()->noContent(202);
    }
}
