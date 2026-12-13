import sharp from "sharp";
import nextConfig from "../../../next.config";

export async function loadSocialImage(source: string, fit: "contain" | "cover"): Promise<string> {
  let url = new URL(source);
  for (let redirectCount = 0; redirectCount < 6; redirectCount++) {
    if (url.username || url.password || !nextConfig.images?.remotePatterns?.some((pattern) =>
      !(pattern instanceof URL) && pattern.hostname === url.hostname && `${pattern.protocol}:` === url.protocol)) {
      throw new Error("The social preview image host is not configured.");
    }
    const response = await fetch(url, { redirect: "manual", signal: AbortSignal.timeout(15000) });
    if (response.status >= 300 && response.status < 400) {
      const location = response.headers.get("location");
      if (!location) {
        throw new Error("The social preview image redirect has no destination.");
      }
      url = new URL(location, url);
      continue;
    }
    if (!response.ok) {
      throw new Error(`The social preview image request failed with status ${response.status}.`);
    }
    const buffer = await readBoundedImage(response);
    const image = await sharp(buffer, { limitInputPixels: 40000000 })
      .resize(500, 500, { fit, background: "#f1f7f4" }).png().toBuffer();
    return `data:image/png;base64,${image.toString("base64")}`;
  }
  throw new Error("The social preview image has too many redirects.");
}

async function readBoundedImage(response: Response): Promise<Buffer> {
  const reader = response.body?.getReader();
  if (!reader) {
    throw new Error("The social preview image response is empty.");
  }
  const chunks: Uint8Array[] = [];
  let size = 0;
  try {
    while (true) {
      const { done, value } = await reader.read();
      if (done) {
        return Buffer.concat(chunks);
      }
      size += value.byteLength;
      if (size > 10 * 1024 * 1024) {
        await reader.cancel();
        throw new Error("The social preview image exceeds the 10 MB size limit.");
      }
      chunks.push(value);
    }
  } finally {
    reader.releaseLock();
  }
}
