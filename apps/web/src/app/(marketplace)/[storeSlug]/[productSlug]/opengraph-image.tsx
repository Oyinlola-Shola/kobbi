import { notFound } from "next/navigation";
import { createSocialImage } from "@/features/seo/SocialImage";
import { imageUrl } from "@/features/seo/metadata";
import { loadProductPage } from "@/services/cachedCatalog";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";

export const size = { width: 1200, height: 630 };
export const contentType = "image/png";
export const alt = "Discover this product on Kobbi";

export default async function ProductOpenGraphImage({ params }: { params: Promise<{ storeSlug: string; productSlug: string }> }) {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  if (!page) {
    notFound();
  }
  return createSocialImage({
    title: page.product.title,
    description: `${page.store.name} · ${formatMinorCurrencyAmount(page.product.price)}`,
    imageUrl: imageUrl(page.product.imageUrl),
    imageFit: "contain",
  });
}
