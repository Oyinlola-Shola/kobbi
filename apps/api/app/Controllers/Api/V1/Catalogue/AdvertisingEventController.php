<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Services\Advertising\Commands\RecordSponsoredEventCommand;
use App\Validators\AdvertisingEventRequest;
use Illuminate\Http\Response;

final class AdvertisingEventController extends Controller
{
    public function store(AdvertisingEventRequest $request, RecordSponsoredEventCommand $command): Response
    {
        $command->recordSponsoredEvent($request->validated('token'), $request->validated('type'));

        return response()->noContent();
    }
}
