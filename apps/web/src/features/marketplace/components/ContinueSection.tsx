import Image from "next/image";
import Link from "next/link";
import { PricePill } from "@/components/ui/PricePill";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import type { StoreCartSummary } from "../types/marketplaceHomeTypes";
import { SectionHeading } from "./SectionHeading";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./ContinueSection.module.css";

type ContinueSectionProps = {
  storeCarts: StoreCartSummary[];
};

function StoreCartCard({ storeCart }: { storeCart: StoreCartSummary }) {
  const { store, items, itemCount, subtotal } = storeCart;
  return (
    <div className={styles.storeCartCard}>
      <div className={styles.storeCartHeader}>
        <div>
          <span className={styles.storeMark} style={{ backgroundColor: store.accentColor }} aria-hidden="true">{store.name.charAt(0)}</span>
          <p className={styles.storeName}>{store.name}</p>
          <p className={styles.subtotal}>Subtotal: <strong>{formatMinorCurrencyAmount(subtotal)}</strong></p>
        </div>
        <div className={styles.thumbnailStack} aria-hidden="true">
          {items.slice(0, 3).map((item, itemIndex) => (
            <span key={item.id} className={styles.stackedThumbnail} style={{ zIndex: 3 - itemIndex, transform: `translateX(${itemIndex * -14}px) rotate(${itemIndex * -6}deg)` }}>
              <Image src={item.imageUrl} alt="" fill sizes="56px" className={styles.thumbnailImage} />
            </span>
          ))}
          <span className={styles.countBadge}>{itemCount}</span>
        </div>
      </div>
      <Link href={`/carts/${store.slug}`} className={styles.checkoutButton}>
        Continue to checkout
      </Link>
    </div>
  );
}

export function ContinueSection({ storeCarts }: ContinueSectionProps) {
  if (storeCarts.length === 0) {
    return null;
  }
  return (
    <section className={homeStyles.section} aria-labelledby="continue-heading">
      <SectionHeading headingIdentifier="continue-heading" title="Continue" />
      <HorizontalRail>
        {storeCarts.flatMap((storeCart) => [
          <StoreCartCard key={storeCart.store.slug} storeCart={storeCart} />,
          ...storeCart.items.map((item) => (
            <Link key={`${storeCart.store.slug}-${item.id}`} href={`/products/${item.slug}`} className={styles.cartProductTile} aria-label={`View ${item.title} details`}>
              <Image src={item.imageUrl} alt="" fill sizes="190px" className={styles.thumbnailImage} />
              <PricePill product={item} />
            </Link>
          )),
        ])}
      </HorizontalRail>
    </section>
  );
}
