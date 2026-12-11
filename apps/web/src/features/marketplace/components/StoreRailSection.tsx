import { StoreCard } from "@/components/stores/StoreCard";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import type { StoreWithPreviewProducts } from "../types/marketplaceHomeTypes";
import { SectionHeading } from "./SectionHeading";
import styles from "./MarketplaceHome.module.css";

type StoreRailSectionProps = {
  sectionIdentifier: string;
  title: string;
  titleHref?: string;
  stores: StoreWithPreviewProducts[];
  showsPreviewPrices: boolean;
};

export function StoreRailSection({ sectionIdentifier, title, titleHref, stores, showsPreviewPrices }: StoreRailSectionProps) {
  const headingIdentifier = `${sectionIdentifier}-heading`;

  return (
    <section className={styles.section} aria-labelledby={headingIdentifier}>
      <SectionHeading headingIdentifier={headingIdentifier} title={title} href={titleHref} />
      <HorizontalRail>
        {stores.map((storeWithPreviewProducts) => (
          <StoreCard key={storeWithPreviewProducts.store.slug} storeWithPreviewProducts={storeWithPreviewProducts} showsPreviewPrices={showsPreviewPrices} />
        ))}
      </HorizontalRail>
    </section>
  );
}
