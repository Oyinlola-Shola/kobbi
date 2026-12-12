export function readKobbiApiOrigin(): string {
  const kobbiApiOrigin = process.env.NEXT_PUBLIC_KOBBI_API_ORIGIN;
  if (!kobbiApiOrigin) {
    throw new Error("NEXT_PUBLIC_KOBBI_API_ORIGIN must be set. See apps/web/.env.example.");
  }
  return new URL(kobbiApiOrigin).origin;
}
