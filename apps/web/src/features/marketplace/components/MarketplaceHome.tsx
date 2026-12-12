import { CategoryRail } from "@/components/layouts/CategoryRail";
import type { MarketplaceCategory } from "@/features/discovery/types/discoveryTypes";
import type { MarketplaceHome as MarketplaceHomeData } from "../types/marketplaceHomeTypes";
import { CategoryProductSwitcher } from "./CategoryProductSwitcher";
import { ContinueSection } from "./ContinueSection";
import { CuratedCollectionsCarousel } from "./CuratedCollectionsCarousel";
import { DiscoverHeadline } from "./DiscoverHeadline";
import { HeroCarousel } from "./HeroCarousel";
import { SpotlightSection } from "./SpotlightSection";
import { StoreRailSection } from "./StoreRailSection";
import styles from "./MarketplaceHome.module.css";

type MarketplaceHomeProps = {
  home: MarketplaceHomeData;
  categories: MarketplaceCategory[];
};

export function MarketplaceHome({ home, categories }: MarketplaceHomeProps) {
  const { categoryStoreRail } = home;
  return (
    <main>
      <h1 className="visually-hidden">Kobbi marketplace</h1>
      <CategoryRail categories={categories} />
      <div className={styles.home}>
        <HeroCarousel slides={home.heroSlides} />
        <ContinueSection />
        <StoreRailSection sectionIdentifier="trending-stores" title="Trending stores" stores={home.trendingStores} showsPreviewPrices />
        <CategoryProductSwitcher groups={home.categoryProductGroups} />
        <StoreRailSection sectionIdentifier={`category-${categoryStoreRail.categorySlug}`} title={categoryStoreRail.categoryName} titleHref={`/categories/${categoryStoreRail.categorySlug}`} stores={categoryStoreRail.stores} showsPreviewPrices={false} />
        <SpotlightSection groups={home.spotlightGroups} />
        <DiscoverHeadline images={home.discoverHeadlineImages} />
        <CuratedCollectionsCarousel collections={home.curatedCollections} />
      </div>
    </main>
  );
}
