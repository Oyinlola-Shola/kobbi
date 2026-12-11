export const kobbiApiVersionPath = "/api/v1";

export function buildVersionedApiBaseUrl(kobbiApiOrigin: string): string {
  const apiOriginUrl = new URL(kobbiApiOrigin);

  if (apiOriginUrl.pathname !== "/" || apiOriginUrl.search !== "" || apiOriginUrl.hash !== "") {
    throw new Error("The Kobbi API origin must not include a path, query, or fragment.");
  }

  return `${apiOriginUrl.origin}${kobbiApiVersionPath}`;
}
