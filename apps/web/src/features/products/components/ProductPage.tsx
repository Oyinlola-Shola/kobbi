import type { ProductPageData } from "@kobbi/api-contracts";
import { EmptyState } from "@/components/ui/EmptyState";
import { ProductAccordionSection } from "./ProductAccordionSection";
import { ProductDeliveryAndReturns } from "./ProductDeliveryAndReturns";
import { ProductDescription } from "./ProductDescription";
import { ProductGallery } from "./ProductGallery";
import { ProductPurchasePanel } from "./ProductPurchasePanel";
import { ProductRecommendations } from "./ProductRecommendations";
import { ProductReviews } from "./ProductReviews";
import { ProductStoreCard } from "./ProductStoreCard";
import detailStyles from "./ProductDetailSections.module.css";
import styles from "./ProductPage.module.css";

type ProductPageProps = {
  page: ProductPageData;
};

export function ProductPage({ page }: ProductPageProps) {
  const { product, store } = page;
  return (
    <main>
      <div className={styles.layout}>
        <ProductGallery productTitle={product.title} imageUrls={product.galleryImageUrls} />
        <div className={styles.details}>
          <ProductPurchasePanel product={product} store={store} />
          <div className={styles.sections}>
            <ProductAccordionSection sectionIdentifier="highlights" title="Highlights">
              <ul className={detailStyles.highlights}>
                {product.highlights.map((highlight) => (
                  <li key={highlight}>{highlight}</li>
                ))}
              </ul>
              <p className={detailStyles.sourceCaption}>Provided by {store.name}</p>
            </ProductAccordionSection>
            <ProductAccordionSection sectionIdentifier="description" title="Description" isInitiallyOpen={false}>
              <ProductDescription description={product.description} />
            </ProductAccordionSection>
            {product.rating !== null && product.reviewCount !== null ? (
              <ProductAccordionSection sectionIdentifier="reviews" title="Reviews" trailing={<>{product.rating} ★ ({product.reviewCount})</>}>
                <ProductReviews product={product} />
              </ProductAccordionSection>
            ) : (
              <ProductAccordionSection sectionIdentifier="reviews" title="Reviews">
                <EmptyState illustration="reviews" size="compact" title="No reviews yet" body="Be the first to review this after your order arrives." />
              </ProductAccordionSection>
            )}
            <ProductAccordionSection sectionIdentifier="delivery-and-returns" title="Delivery & Returns">
              <ProductDeliveryAndReturns storeName={store.name} storeSlug={store.slug} />
            </ProductAccordionSection>
          </div>
          <ProductStoreCard store={store} />
        </div>
      </div>
      <ProductRecommendations
        products={page.recommendations}
        categoryName={page.categoryName}
        categoryHref={page.categoryHref}
        categoryTileColor={page.categoryTileColor}
        categoryPreviewProducts={page.categoryPreviewProducts}
        storeName={store.name}
        storeHref={`/stores/${store.slug}`}
        storeCoverImageUrl={store.coverImageUrl}
      />
    </main>
  );
}
