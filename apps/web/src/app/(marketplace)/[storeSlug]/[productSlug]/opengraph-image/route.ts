import { notFound } from "next/navigation";
import { createSocialImage } from "@/features/seo/SocialImage";
import { imageUrl } from "@/features/seo/metadata";
import { loadProductPage } from "@/services/cachedCatalog";

export async function GET(_request: Request, { params }: { params: Promise<{ storeSlug: string; productSlug: string }> }) {
  const { storeSlug, productSlug } = await params;
  const page = await loadProductPage(storeSlug, productSlug);
  if (!page) {
    notFound();
  }
  const currencyFormatter = new Intl.NumberFormat("en-NG", { style: "currency", currency: page.product.price.currency, currencyDisplay: "code" });
  const fractionDigits = currencyFormatter.resolvedOptions().maximumFractionDigits ?? 2;
  const price = currencyFormatter.format(page.product.price.amountMinor / 10 ** fractionDigits);
  return createSocialImage({
    title: page.product.title,
    description: `${page.store.name} · ${price}`,
    imageUrl: page.product.imageUrl.trim() ? imageUrl(page.product.imageUrl) : null,
    imageFit: "contain",
  });
}
