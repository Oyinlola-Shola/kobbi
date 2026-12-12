import { buildVersionedApiBaseUrl } from "@kobbi/shared-config";

export function readVersionedApiBaseUrl(): string {
  const kobbiApiOrigin = process.env.NEXT_PUBLIC_KOBBI_API_ORIGIN;
  if (!kobbiApiOrigin) {
    throw new Error("NEXT_PUBLIC_KOBBI_API_ORIGIN must be set. See apps/web/.env.example.");
  }
  return buildVersionedApiBaseUrl(kobbiApiOrigin);
}

export const catalogDataSource: "mock" | "api" = process.env.NEXT_PUBLIC_KOBBI_CATALOG_DATA_SOURCE === "api" ? "api" : "mock";
