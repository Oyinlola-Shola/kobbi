import Image from "next/image";
import Link from "next/link";
import { ArrowRightIcon } from "@/components/ui/Icons";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { PricePill } from "@/components/ui/PricePill";
import { SaveProductButton } from "@/components/ui/SaveProductButton";
import type { ProductSummary } from "@/features/products/types/productTypes";
import type { SpotlightGroup } from "../types/marketplaceHomeTypes";
import { SectionHeading } from "./SectionHeading";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./SpotlightSection.module.css";

type SpotlightSectionProps = {
  groups: SpotlightGroup[];
};

const productTilePlacements = [styles.smallBottomLeft, styles.smallBottomRight, styles.smallTopLeft, styles.smallTopRight, styles.largeTile];

function SpotlightProductTile({ product, placementClassName }: { product: ProductSummary; placementClassName: string | undefined }) {
  return (
    <div className={`${styles.productTile} ${placementClassName ?? ""}`} data-reveals-save-button>
      <Link href={`/products/${product.slug}`} className={styles.productLink} aria-label={`View ${product.title} details`}>
        <Image src={product.imageUrl} alt="" fill sizes="300px" className={styles.productImage} />
        <PricePill product={product} prefersDiscountLabel />
        <span className={styles.productCaption}>
          {product.isSponsored ? <span className={styles.sponsoredLabel}>Sponsored</span> : null}
          <span>{product.storeName}</span>
          <span className={styles.captionTitle}>{product.title}</span>
        </span>
      </Link>
      <SaveProductButton productTitle={product.title} />
    </div>
  );
}

export function SpotlightSection({ groups }: SpotlightSectionProps) {
  return (
    <section className={homeStyles.section} aria-labelledby="spotlight-heading">
      <div className={homeStyles.headingRow}>
        <SectionHeading headingIdentifier="spotlight-heading" title="In the spotlight" />
      </div>
      <HorizontalRail gap={8}>
        {groups.map((group) => (
          <div key={group.curationSlug} className={styles.group}>
            <Link href={`/categories/${group.curationSlug}`} className={styles.curationTile}>
              <Image src={group.curationImageUrl} alt="" fill sizes="300px" className={styles.curationImage} />
              <span className={styles.curationArrow} aria-hidden="true">
                <ArrowRightIcon size={16} />
              </span>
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
