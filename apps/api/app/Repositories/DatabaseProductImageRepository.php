<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\ProductStatus;
use App\Errors\ProductImageUnavailableException;
use App\Errors\ProductNotDraftException;
use App\Interfaces\ProductImageRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseProductImageRepository implements ProductImageRepositoryInterface
{
    public function replaceStoreProductImages(string $storeId, string $productId, array $mediaFileIds): array
    {
        return DB::transaction(function () use ($storeId, $productId, $mediaFileIds): array {
            $product = DB::table('products')->where('store_id', $storeId)->where('id', $productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft->value) {
                throw new ProductNotDraftException;
            }
            $count = DB::table('media_files')->where('store_id', $storeId)->whereIn('id', $mediaFileIds)
                ->where('status', MediaFileStatus::Uploaded->value)->where('purpose', MediaPurpose::ProductImage->value)->count();
            if ($count !== count($mediaFileIds)) {
                throw new ProductImageUnavailableException;
            }
            DB::table('product_images')->where('store_id', $storeId)->where('product_id', $productId)->delete();
            foreach ($mediaFileIds as $position => $mediaFileId) {
                DB::table('product_images')->insert([
                    'id' => (string) Str::uuid(), 'store_id' => $storeId, 'product_id' => $productId,
                    'media_file_id' => $mediaFileId, 'position' => $position,
                ]);
            }

            return $mediaFileIds;
        });
    }
}
