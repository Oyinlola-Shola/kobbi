import { buildVersionedApiBaseUrl } from "@kobbi/shared-config";

const kobbiApiOrigin = process.env.NEXT_PUBLIC_KOBBI_API_ORIGIN;

if (!kobbiApiOrigin) {
  throw new Error("NEXT_PUBLIC_KOBBI_API_ORIGIN must be set. See apps/web/.env.example.");
}

export const versionedApiBaseUrl = buildVersionedApiBaseUrl(kobbiApiOrigin);
