export function readSiteOrigin(): string {
  const value = process.env.NEXT_PUBLIC_KOBBI_SITE_ORIGIN;
  if (!value) {
    throw new Error("NEXT_PUBLIC_KOBBI_SITE_ORIGIN must be set. See apps/web/.env.example.");
  }
  const url = new URL(value);
  if (!["http:", "https:"].includes(url.protocol) || url.username || url.password || url.pathname !== "/" || url.search || url.hash) {
    throw new Error("NEXT_PUBLIC_KOBBI_SITE_ORIGIN must be an HTTP(S) origin without a path, credentials, query, or fragment.");
  }
  return url.origin;
}
