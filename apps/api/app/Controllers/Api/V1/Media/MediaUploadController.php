<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Media;

use App\Controllers\Controller;
use App\Enums\MediaPurpose;
use App\Enums\MediaOwnerType;
use App\Resources\MediaFileResource;
use App\Services\Media\Commands\CompleteMediaUploadCommand;
use App\Services\Media\Commands\RequestMediaUploadCommand;
use App\Services\Media\Queries\GetPrivateMediaAccessQuery;
use App\Services\Media\Dtos\RequestMediaUploadData;
use App\Validators\OwnAccountRequest;
use App\Validators\RequestMediaUploadRequest;
use Illuminate\Http\JsonResponse;

final class MediaUploadController extends Controller
{
    public function requestUpload(RequestMediaUploadRequest $request, RequestMediaUploadCommand $command): JsonResponse
    {
        $data = $request->validated();
        $result = $command->requestMediaUpload($request->authenticatedUser(), new RequestMediaUploadData(
            MediaPurpose::from($data['purpose']), MediaOwnerType::from($data['ownerType']),
            $data['ownerId'], $data['fileName'], $data['mimeType'],
            (int) $data['sizeInBytes'],
        ));
        $upload = $result['upload'];

        return response()->json([
            'mediaFileId' => $result['mediaFile']->id,
            'uploadUrl' => $upload->uploadUrl,
            'headers' => $upload->requiredRequestHeaders,
            'expiresAt' => $upload->expiresAt->format(DATE_ATOM),
        ], 201);
    }

    public function privateMediaAccess(string $mediaFileId, OwnAccountRequest $request, GetPrivateMediaAccessQuery $query): JsonResponse
    {
        return response()->json($query->getPrivateMediaAccess($request->authenticatedUser(), $mediaFileId));
    }

    public function completeUpload(string $mediaFileId, OwnAccountRequest $request, CompleteMediaUploadCommand $command): MediaFileResource
    {
        return new MediaFileResource($command->completeMediaUpload($request->authenticatedUser(), $mediaFileId));
    }
}
