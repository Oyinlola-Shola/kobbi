import {
  ALLOWED_MIME_TYPES,
  IMAGE_UPLOAD_PURPOSES,
  MAXIMUM_UPLOAD_BYTES,
  MAXIMUM_PUBLIC_IMAGE_BYTES,
  MAXIMUM_VERIFICATION_BYTES,
  MEDIA_PURPOSES,
  MEDIA_VISIBILITIES,
  MINIMUM_UPLOAD_BYTES,
} from "./constants/index.mjs";
import {
  UploadBodyRequiredError,
  UploadSizeMismatchError,
  UploadTooLargeError,
} from "./errors/index.mjs";

const encoder = new TextEncoder();

export const mediaUploadWorker = {
  async fetch(request, environment) {
    const origin = request.headers.get("Origin");
    const corsHeaders = createCorsHeaders(origin, environment.ALLOWED_ORIGINS);
    if (request.method === "OPTIONS") {
      return corsHeaders === null ? new Response(null, { status: 403 }) : new Response(null, { status: 204, headers: corsHeaders });
    }
    if (request.method !== "PUT") {
      return new Response("Method Not Allowed", { status: 405, headers: { Allow: "PUT, OPTIONS" } });
    }
    if (origin !== null && corsHeaders === null) {
      return new Response("Origin is not allowed", { status: 403 });
    }

    const token = new URL(request.url).pathname.split("/").at(-1);
    const grant = await verifyUploadGrant(token, environment.UPLOAD_GRANT_SECRET);
    if (grant === null) {
      return new Response("Upload grant is invalid", { status: 403 });
    }
    if (grant.expiresAt <= Math.floor(Date.now() / 1000)) {
      return new Response("Upload grant has expired", { status: 410 });
    }
    if (!isValidUploadGrant(grant)) {
      return new Response("Upload grant is invalid", { status: 403 });
    }
    if (request.headers.get("Content-Type") !== grant.mimeType) {
      return new Response("Content type does not match the upload grant", { status: 415 });
    }

    const declaredLength = request.headers.get("Content-Length");
    if (declaredLength !== null && (!/^\d+$/.test(declaredLength) || Number(declaredLength) !== grant.sizeInBytes)) {
      return new Response("Content length does not match the upload grant", { status: 413 });
    }

    let body;
    try {
      body = await readExactBody(request.body, grant.sizeInBytes);
    } catch (error) {
      const status = error instanceof UploadTooLargeError ? 413 : 422;
      return new Response("Upload size does not match the upload grant", { status });
    }

    const bucket = grant.visibility === MEDIA_VISIBILITIES.PUBLIC
      ? environment.PUBLIC_MEDIA_BUCKET
      : environment.PRIVATE_MEDIA_BUCKET;
    await bucket.put(grant.objectKey, body, { httpMetadata: { contentType: grant.mimeType } });
    return new Response(null, { status: 201, headers: corsHeaders ?? undefined });
  },
};

export default mediaUploadWorker;
export * from "./constants/index.mjs";
export * from "./errors/index.mjs";

export async function verifyUploadGrant(token, secret) {
  if (typeof token !== "string" || typeof secret !== "string" || secret.length < 32) {
    return null;
  }
  const [payload, signature, extra] = token.split(".");
  if (!payload || !signature || extra !== undefined) {
    return null;
  }
  try {
    const key = await crypto.subtle.importKey("raw", encoder.encode(secret), { name: "HMAC", hash: "SHA-256" }, false, ["verify"]);
    const signatureBytes = decodeBase64Url(signature);
    if (!await crypto.subtle.verify("HMAC", key, signatureBytes, encoder.encode(payload))) {
      return null;
    }
    return JSON.parse(new TextDecoder().decode(decodeBase64Url(payload)));
  } catch {
    return null;
  }
}

export function isValidUploadGrant(grant) {
  if (!grant || !Number.isInteger(grant.sizeInBytes) || grant.sizeInBytes < MINIMUM_UPLOAD_BYTES
    || grant.sizeInBytes > MAXIMUM_UPLOAD_BYTES || !Number.isInteger(grant.maximumSizeInBytes)
    || !Number.isInteger(grant.expiresAt)) {
    return false;
  }
  const keyParts = typeof grant.objectKey === "string" ? grant.objectKey.split("/") : [];
  if (keyParts.length !== 5 || !["stores", "users"].includes(keyParts[0])
    || !isUuid(keyParts[1]) || !isUuid(keyParts[3]) || keyParts[4] !== "pending") {
    return false;
  }
  const purpose = keyParts[2];
  const expectedVisibility = visibilityForPurpose(purpose);
  return expectedVisibility !== null && grant.visibility === expectedVisibility
    && grant.maximumSizeInBytes === maximumUploadBytes(purpose)
    && grant.sizeInBytes <= grant.maximumSizeInBytes
    && ALLOWED_MIME_TYPES.includes(grant.mimeType)
    && (IMAGE_UPLOAD_PURPOSES.includes(purpose) === grant.mimeType.startsWith("image/"))
    && validOwnerPurpose(keyParts[0], purpose, keyParts[1]);
}

function validOwnerPurpose(ownerPrefix, purpose, ownerId) {
  if (purpose === MEDIA_PURPOSES.STORE_VERIFICATION || purpose === MEDIA_PURPOSES.STORE_COVER
    || purpose === MEDIA_PURPOSES.STORE_LOGO || purpose === MEDIA_PURPOSES.PRODUCT_IMAGE) {
    return ownerPrefix === "stores" && isUuid(ownerId);
  }
  return (ownerPrefix === "users" || ownerPrefix === "stores") && isUuid(ownerId);
}

function maximumUploadBytes(purpose) {
  return purpose === MEDIA_PURPOSES.STORE_VERIFICATION ? MAXIMUM_VERIFICATION_BYTES : MAXIMUM_PUBLIC_IMAGE_BYTES;
}

function visibilityForPurpose(purpose) {
  if (IMAGE_UPLOAD_PURPOSES.includes(purpose)) {
    return MEDIA_VISIBILITIES.PUBLIC;
  }
  if (purpose === MEDIA_PURPOSES.STORE_VERIFICATION || purpose === MEDIA_PURPOSES.MESSAGE_ATTACHMENT || purpose === MEDIA_PURPOSES.SUPPORT_EVIDENCE) {
    return MEDIA_VISIBILITIES.PRIVATE;
  }
  return null;
}

async function readExactBody(body, expectedSize) {
  if (body === null) {
    throw new UploadBodyRequiredError();
  }
  const reader = body.getReader();
  const chunks = [];
  let totalSize = 0;
  try {
    while (true) {
      const { done, value } = await reader.read();
      if (done) {
        break;
      }
      totalSize += value.byteLength;
      if (totalSize > expectedSize || totalSize > MAXIMUM_UPLOAD_BYTES) {
        await reader.cancel();
        throw new UploadTooLargeError();
      }
      chunks.push(value);
    }
  } finally {
    reader.releaseLock();
  }
  if (totalSize !== expectedSize) {
    throw new UploadSizeMismatchError();
  }
  const output = new Uint8Array(totalSize);
  let offset = 0;
  for (const chunk of chunks) {
    output.set(chunk, offset);
    offset += chunk.byteLength;
  }
  return output;
}

function createCorsHeaders(origin, allowedOrigins) {
  if (origin === null) {
    return new Headers();
  }
  const allowed = (allowedOrigins ?? "").split(",").map((item) => item.trim()).filter(Boolean);
  if (!allowed.includes(origin)) {
    return null;
  }
  return new Headers({
    "Access-Control-Allow-Origin": origin,
    "Access-Control-Allow-Methods": "PUT, OPTIONS",
    "Access-Control-Allow-Headers": "Content-Type",
    "Access-Control-Max-Age": "600",
    Vary: "Origin",
  });
}

function decodeBase64Url(value) {
  const normalized = value.replaceAll("-", "+").replaceAll("_", "/");
  const decoded = atob(normalized.padEnd(Math.ceil(normalized.length / 4) * 4, "="));
  return Uint8Array.from(decoded, (character) => character.charCodeAt(0));
}

function isUuid(value) {
  return /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(value);
}

