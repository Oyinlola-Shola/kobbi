import { bindings, defineConfig } from "cf/config";

export default defineConfig({
  accountId: process.env.CLOUDFLARE_ACCOUNT_ID,
  worker: {
    name: "kobbi-r2-upload-gateway",
    entrypoint: "src/index.mjs",
    compatibilityDate: "2026-12-15",
    workersDev: true,
    env: {
      PUBLIC_MEDIA_BUCKET: bindings.r2({ name: "kobbi-public-media" }),
      PRIVATE_MEDIA_BUCKET: bindings.r2({ name: "kobbi-private-media" }),
      UPLOAD_GRANT_SECRET: bindings.secret(),
      ALLOWED_ORIGINS: bindings.text(process.env.MEDIA_UPLOAD_ALLOWED_ORIGINS ?? ""),
    },
  },
});
