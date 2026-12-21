<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Services\Advertising\Commands\RecordAdvertisingEventCommand;
use App\Validators\AdvertisingEventRequest;
use Illuminate\Http\JsonResponse;

final class AdvertisingEventController extends Controller
{
    public function store(AdvertisingEventRequest $request, RecordAdvertisingEventCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->recordAdvertisingEvent($request->validated())], 201);
    }
}
