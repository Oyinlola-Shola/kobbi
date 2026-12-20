export const MAXIMUM_UPLOAD_BYTES = 10_000_000;
export const MINIMUM_UPLOAD_BYTES = 1;
export const ALLOWED_MIME_TYPES = Object.freeze(["image/jpeg", "image/png", "image/webp", "application/pdf"]);
export const IMAGE_UPLOAD_PURPOSES = Object.freeze(["store_cover", "store_logo", "product_image"]);
export const MAXIMUM_PUBLIC_IMAGE_BYTES = 8_000_000;
export const MAXIMUM_VERIFICATION_BYTES = 10_000_000;
export const MEDIA_VISIBILITIES = Object.freeze({
  PUBLIC: "public",
  PRIVATE: "private",
});
export const MEDIA_PURPOSES = Object.freeze({
  STORE_COVER: "store_cover",
  STORE_LOGO: "store_logo",
  STORE_VERIFICATION: "store_verification",
  PRODUCT_IMAGE: "product_image",
  MESSAGE_ATTACHMENT: "message_attachment",
  SUPPORT_EVIDENCE: "support_evidence",
});
