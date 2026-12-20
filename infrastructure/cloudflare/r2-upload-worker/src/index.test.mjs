import assert from "node:assert/strict";
import { createHmac } from "node:crypto";
import test from "node:test";
import { isValidUploadGrant, mediaUploadWorker } from "./index.mjs";

const secret = "0123456789abcdef0123456789abcdef";

test("uploads the exact granted bytes only to the visibility-selected bucket", async () => {
  const grant = createGrant({
    visibility: "private",
    mimeType: "application/pdf",
    sizeInBytes: 4,
    objectKey: "stores/123e4567-e89b-42d3-a456-426614174000/store_verification/123e4567-e89b-42d3-a456-426614174001/pending",
    maximumSizeInBytes: 10_000_000,
  });
  const uploaded = [];
  const environment = createEnvironment(uploaded);
  const response = await mediaUploadWorker.fetch(createUploadRequest(grant, new Uint8Array([1, 2, 3, 4])), environment);

  assert.equal(response.status, 201);
  assert.equal(uploaded.length, 1);
  assert.equal(uploaded[0].bucket, "private");
  assert.equal(uploaded[0].key, grant.objectKey);
  assert.equal(uploaded[0].options.httpMetadata.contentType, "application/pdf");
});

test("rejects content that exceeds its grant before calling R2", async () => {
  const grant = createGrant({ sizeInBytes: 4 });
  const uploaded = [];
  const body = new ReadableStream({
    start(controller) {
      controller.enqueue(new Uint8Array([1, 2, 3]));
      controller.enqueue(new Uint8Array([4, 5]));
      controller.close();
    },
  });
  const response = await mediaUploadWorker.fetch(createUploadRequest(grant, body, null), createEnvironment(uploaded));

  assert.equal(response.status, 413);
  assert.equal(uploaded.length, 0);
});

test("rejects missing and undersized bodies before calling R2", async () => {
  const grant = createGrant({ sizeInBytes: 4 });
  const uploaded = [];
  const missing = await mediaUploadWorker.fetch(createUploadRequest(grant, null), createEnvironment(uploaded));
  const undersized = await mediaUploadWorker.fetch(createUploadRequest(grant, new Uint8Array([1, 2, 3])), createEnvironment(uploaded));

  assert.equal(missing.status, 422);
  assert.equal(undersized.status, 422);
  assert.equal(uploaded.length, 0);
});

test("rejects content type, declared length, expiry, and invalid object keys", async () => {
  const uploaded = [];
  const environment = createEnvironment(uploaded);
  const grant = createGrant({ sizeInBytes: 2 });
  const wrongType = await mediaUploadWorker.fetch(createUploadRequest(grant, new Uint8Array([1, 2]), 2, "text/plain"), environment);
  const wrongLength = await mediaUploadWorker.fetch(createUploadRequest(grant, new Uint8Array([1, 2]), 3), environment);
  const expiredGrant = createGrant({ expiresAt: 1 });
  const expired = await mediaUploadWorker.fetch(createUploadRequest(expiredGrant, new Uint8Array([1, 2])), environment);

  assert.equal(wrongType.status, 415);
  assert.equal(wrongLength.status, 413);
  assert.equal(expired.status, 410);
  assert.equal(isValidUploadGrant({ ...grant, objectKey: "stores/../product_image/file/pending" }), false);
  assert.equal(uploaded.length, 0);
});

test("rejects forged grants and public objects keyed as private evidence", async () => {
  const uploaded = [];
  const grant = createGrant({ objectKey: "stores/123e4567-e89b-42d3-a456-426614174000/store_verification/123e4567-e89b-42d3-a456-426614174001/pending", visibility: "public", mimeType: "application/pdf", sizeInBytes: 4 });
  const invalidKey = await mediaUploadWorker.fetch(createUploadRequest(grant, new Uint8Array([1, 2, 3, 4])), createEnvironment(uploaded));
  const forged = createUploadRequest(createGrant(), new Uint8Array([1, 2, 3, 4]));
  const tokenUrl = new URL(forged.url);
  const [payload, signature] = tokenUrl.pathname.split("/").at(-1).split(".");
  const corruptedSignature = `${signature.startsWith("A") ? "B" : "A"}${signature.slice(1)}`;
  tokenUrl.pathname = `/v1/uploads/${payload}.${corruptedSignature}`;
  const forgedUrl = tokenUrl.toString();
  const forgedResponse = await mediaUploadWorker.fetch(new Request(forgedUrl, { method: "PUT", headers: forged.headers, body: new Uint8Array([1, 2, 3, 4]) }), createEnvironment(uploaded));

  assert.equal(invalidKey.status, 403);
  assert.equal(forgedResponse.status, 403);
  assert.equal(uploaded.length, 0);
});

test("enforces allowed origins during preflight and upload", async () => {
  const environment = createEnvironment([]);
  environment.ALLOWED_ORIGINS = "https://shop.example";
  const rejected = await mediaUploadWorker.fetch(new Request("https://upload.example/v1/uploads/token", {
    method: "OPTIONS", headers: { Origin: "https://evil.example" },
  }), environment);
  const accepted = await mediaUploadWorker.fetch(new Request("https://upload.example/v1/uploads/token", {
    method: "OPTIONS", headers: { Origin: "https://shop.example" },
  }), environment);

  assert.equal(rejected.status, 403);
  assert.equal(accepted.status, 204);
  assert.equal(accepted.headers.get("Access-Control-Allow-Origin"), "https://shop.example");
});

function createGrant(overrides = {}) {
  return {
    visibility: "public",
    objectKey: "stores/123e4567-e89b-42d3-a456-426614174000/product_image/123e4567-e89b-42d3-a456-426614174001/pending",
    mimeType: "image/webp",
    sizeInBytes: 4,
    maximumSizeInBytes: overrides.objectKey?.includes("/store_verification/") ? 10_000_000 : 8_000_000,
    expiresAt: Math.floor(Date.now() / 1000) + 60,
    ...overrides,
  };
}

function createUploadRequest(grant, body, contentLength = grant.sizeInBytes, contentType = grant.mimeType) {
  const payload = encodeBase64Url(JSON.stringify(grant));
  const signature = createHmac("sha256", secret).update(payload).digest("base64url");
  const headers = { "Content-Type": contentType };
  if (contentLength !== null) {
    headers["Content-Length"] = String(contentLength);
  }
  return new Request(`https://upload.example/v1/uploads/${payload}.${signature}`, {
    method: "PUT", headers, body,
    duplex: "half",
  });
}

function createEnvironment(uploaded) {
  return {
    UPLOAD_GRANT_SECRET: secret,
    ALLOWED_ORIGINS: "",
    PUBLIC_MEDIA_BUCKET: { put: async (key, body, options) => uploaded.push({ bucket: "public", key, body, options }) },
    PRIVATE_MEDIA_BUCKET: { put: async (key, body, options) => uploaded.push({ bucket: "private", key, body, options }) },
  };
}

function encodeBase64Url(value) {
  return Buffer.from(value).toString("base64url");
}
