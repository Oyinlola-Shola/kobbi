import Image from "next/image";
import Link from "next/link";
import type { MarketplaceCategory } from "@kobbi/api-contracts";
import { HorizontalRail } from "../ui/HorizontalRail";
import styles from "./CategoryRail.module.css";

type CategoryRailProps = {
  categories: MarketplaceCategory[];
};

export function CategoryRail({ categories }: CategoryRailProps) {
  return (
    <nav aria-label="Categories" className={styles.categoryRail}>
      <HorizontalRail gap={24} controlVariant="small">
        {categories.map((category) => (
          <Link key={category.slug} href={category.href} className={`${styles.categoryPill} ${category.isCampaign ? styles.campaignPill : ""}`}>
            <span className={styles.circle} aria-hidden="true" />
            <span className={styles.imageFrame} aria-hidden="true">
              {category.thumbnailUrl ? <Image src={category.thumbnailUrl} alt="" fill sizes="48px" className={styles.image} /> : null}
            </span>
            <span className={styles.label}>{category.name}</span>
          </Link>
        ))}
      </HorizontalRail>
    </nav>
  );
}
