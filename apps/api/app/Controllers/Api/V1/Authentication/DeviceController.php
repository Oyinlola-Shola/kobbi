<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Authentication;

use App\Controllers\Controller;
use App\Services\Authentication\Commands\RevokeDeviceCommand;
use App\Services\Authentication\Queries\ListDevicesQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeviceController extends Controller
{
    public function index(Request $request, ListDevicesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listDevices(
            $request->user(),
            $request->hasSession() ? $request->session()->getId() : null,
        )])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, string $type, string $id, RevokeDeviceCommand $command): JsonResponse
    {
        $command->revokeDevice($request->user(), $type, $id);

        return response()->json(null, 204);
    }
}
