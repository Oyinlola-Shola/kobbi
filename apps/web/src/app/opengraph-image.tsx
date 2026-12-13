import { createSocialImage } from "@/features/seo/SocialImage";

export const size = { width: 1200, height: 630 };
export const contentType = "image/png";
export const alt = "Kobbi — find something special";

export default function OpenGraphImage() {
  return createSocialImage();
}
