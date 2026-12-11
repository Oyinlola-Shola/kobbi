import Image from "next/image";
import Link from "next/link";
import type { MarketplaceCategory } from "@/features/marketplace/types/marketplaceHomeTypes";
import styles from "./CategoryRail.module.css";

type CategoryRailProps = {
  categories: MarketplaceCategory[];
};

export function CategoryRail({ categories }: CategoryRailProps) {
  return (
    <nav aria-label="Categories" className={styles.categoryRail}>
      <ul className={styles.categoryList}>
        {categories.map((category) => (
          <li key={category.slug}>
            <Link href={category.href} className={`${styles.categoryLink} ${category.isCampaign ? styles.campaignLink : ""}`}>
              <span className={styles.thumbnail}>
                <Image src={category.thumbnailUrl} alt="" fill sizes="32px" className={styles.thumbnailImage} />
              </span>
              {category.name}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}
