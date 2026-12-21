import type { IsoDateTimeString, UuidString } from "@kobbi/shared-types";

export type ProductImageMimeType = "image/jpeg" | "image/png" | "image/webp";

export type CreateProductImageUploadRequest = {
  fileName: string;
  mimeType: ProductImageMimeType;
  sizeBytes: number;
};

export type ProductImageUploadRequest = {
  mediaFileId: UuidString;
  uploadUrl: string;
  headers: Record<string, string>;
  expiresAt: IsoDateTimeString;
};

export type UploadedProductImage = {
  id: UuidString;
  purpose: "product_image";
  status: "uploaded";
  mimeType: ProductImageMimeType;
  sizeBytes: number;
  url: string;
  uploadedAt: IsoDateTimeString;
};

export const mediaUploadEndpoints = {
  createProductImageUpload: (storeId: UuidString) => `/stores/${encodeURIComponent(storeId)}/media/uploads`,
  completeProductImageUpload: (storeId: UuidString, mediaFileId: UuidString) =>
    `/stores/${encodeURIComponent(storeId)}/media/uploads/${encodeURIComponent(mediaFileId)}/completion`,
} as const;

export interface MediaUploadsApi {
  createProductImageUpload(storeId: UuidString, request: CreateProductImageUploadRequest): Promise<ProductImageUploadRequest>;
  completeProductImageUpload(storeId: UuidString, mediaFileId: UuidString): Promise<UploadedProductImage>;
}
