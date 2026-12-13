import { notFound } from "next/navigation";
import { createSocialImage } from "@/features/seo/SocialImage";
import { imageUrl } from "@/features/seo/metadata";
import { loadStore } from "@/services/cachedCatalog";

export const size = { width: 1200, height: 630 };
export const contentType = "image/png";
export const alt = "Discover this store on Kobbi";

export default async function StoreOpenGraphImage({ params }: { params: Promise<{ storeSlug: string }> }) {
  const { storeSlug } = await params;
  const store = await loadStore(storeSlug);
  if (!store) {
    notFound();
  }
  return createSocialImage({ title: store.name, description: store.tagline, imageUrl: imageUrl(store.coverImageUrl), imageFit: "cover" });
}
