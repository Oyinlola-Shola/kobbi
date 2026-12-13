import { notFound } from "next/navigation";
import { createSocialImage } from "@/features/seo/SocialImage";
import { imageUrl } from "@/features/seo/metadata";
import { loadStore } from "@/services/cachedCatalog";

export async function GET(_request: Request, { params }: { params: Promise<{ storeSlug: string }> }) {
  const { storeSlug } = await params;
  const store = await loadStore(storeSlug);
  if (!store) {
    notFound();
  }
  return createSocialImage({ title: store.name, description: store.tagline, imageUrl: store.coverImageUrl.trim() ? imageUrl(store.coverImageUrl) : null, imageFit: "cover" });
}
