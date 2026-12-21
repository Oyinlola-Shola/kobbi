<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Interfaces\MediaStorageInterface;
use App\Models\Store;
use App\Resources\MediaFileResource;
use App\Services\Media\Commands\CompleteStoreProductImageUploadCommand;
use App\Services\Media\Commands\CreateStoreProductImageUploadCommand;
use App\Validators\CreateStoreProductImageUploadRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreMediaController extends Controller
{
    public function store(
        CreateStoreProductImageUploadRequest $request,
        Store $store,
        CreateStoreProductImageUploadCommand $command,
    ): JsonResponse {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->createStoreProductImageUpload(
            $store->id,
            $request->authenticatedUser(),
            $data['fileName'],
            $data['mimeType'],
            $data['sizeBytes'],
        )], 201)->header('Cache-Control', 'no-store');
    }

    public function complete(
        OwnAccountRequest $request,
        Store $store,
        string $mediaFile,
        CompleteStoreProductImageUploadCommand $command,
        MediaStorageInterface $storage,
    ): JsonResponse {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $media = $command->completeStoreProductImageUpload($store->id, $mediaFile);
        $url = $storage->getPublicMediaUrl($media->object_key);

        return response()->json(['data' => (new MediaFileResource($media, $url))->resolve($request)], 201)
            ->header('Cache-Control', 'no-store');
    }
}
