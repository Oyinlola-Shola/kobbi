import Image from "next/image";
import Link from "next/link";
import { ArrowRightIcon } from "@/components/ui/Icons";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { PricePill } from "@/components/ui/PricePill";
import { SaveProductButton } from "@/components/ui/SaveProductButton";
import type { ProductSummary, SpotlightGroup } from "../types/marketplaceHomeTypes";
import { SectionHeading } from "./SectionHeading";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./SpotlightSection.module.css";

type SpotlightSectionProps = {
  groups: SpotlightGroup[];
};

const productTilePlacements = [styles.smallBottomLeft, styles.smallBottomRight, styles.smallTopLeft, styles.smallTopRight, styles.largeTile];

function SpotlightProductTile({ product, placementClassName }: { product: ProductSummary; placementClassName: string | undefined }) {
  return (
    <div className={`${styles.productTile} ${placementClassName ?? ""}`}>
      <Link href={`/products/${product.slug}`} className={styles.productLink}>
        <Image src={product.imageUrl} alt={`View ${product.title} details`} fill sizes="260px" className={styles.productImage} />
        <PricePill product={product} preferDiscountLabel />
        <span className={styles.productCaption}>
          {product.isSponsored ? <span className={styles.sponsoredLabel}>Sponsored</span> : null}
          <span className={styles.captionStore}>{product.storeName}</span>
          <span className={styles.captionTitle}>{product.title}</span>
        </span>
      </Link>
      <SaveProductButton productTitle={product.title} className={styles.tileSaveButton} />
    </div>
  );
}

export function SpotlightSection({ groups }: SpotlightSectionProps) {
  return (
    <section className={homeStyles.section} aria-labelledby="spotlight-heading">
      <SectionHeading headingIdentifier="spotlight-heading" title="In the spotlight" />
      <HorizontalRail gap={8}>
        {groups.map((group) => (
          <div key={group.curationSlug} className={styles.group}>
            <Link href={`/campaigns/${group.curationSlug}`} className={styles.curationTile}>
              <Image src={group.curationImageUrl} alt="" fill sizes="260px" className={styles.curationImage} />
              <span className={styles.curationArrow} aria-hidden="true"><ArrowRightIcon width={16} height={16} /></span>
              <h3 className={styles.curationTitle}>{group.curationTitle}</h3>
            </Link>
            {group.products.slice(0, productTilePlacements.length).map((product, productIndex) => (
              <SpotlightProductTile key={product.id} product={product} placementClassName={productTilePlacements[productIndex]} />
            ))}
          </div>
        ))}
      </HorizontalRail>
    </section>
  );
}
