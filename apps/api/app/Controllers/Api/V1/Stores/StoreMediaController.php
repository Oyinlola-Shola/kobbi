<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Media\Commands\RemoveStoreMediaCommand;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\Response;

final class StoreMediaController extends Controller
{
    public function destroy(string $storeId, string $mediaFileId, OwnAccountRequest $request, RemoveStoreMediaCommand $command): Response
    {
        $command->removeStoreMedia($request->authenticatedUser(), $storeId, $mediaFileId);
        return response()->noContent();
    }
}
