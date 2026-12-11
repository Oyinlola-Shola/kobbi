import Image from "next/image";
import type { CSSProperties } from "react";
import Link from "next/link";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import type { CuratedCollection } from "../types/marketplaceHomeTypes";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./CuratedCollectionsCarousel.module.css";

type CuratedCollectionsCarouselProps = {
  collections: CuratedCollection[];
};

export function CuratedCollectionsCarousel({ collections }: CuratedCollectionsCarouselProps) {
  return (
    <section className={homeStyles.section} aria-label="Curated collections" aria-roledescription="carousel">
      <HorizontalRail loopsAtEnd gap={10}>
        {collections.map((collection, collectionIndex) => (
          <div key={collection.slug} role="group" aria-roledescription="slide" aria-label={`${collectionIndex + 1} / ${collections.length}`}>
            <Link href={`/campaigns/${collection.slug}`} className={styles.collectionCard}>
              <Image src={collection.imageUrl} alt="" fill sizes="330px" className={styles.collectionImage} />
              <span className={styles.thumbnailFan} aria-hidden="true">
                {collection.thumbnailUrls.slice(0, 3).map((thumbnailUrl, thumbnailIndex) => (
                  <span key={thumbnailUrl} className={styles.fanThumbnail} style={{ "--fan-position": thumbnailIndex - 1 } as CSSProperties}>
                    <Image src={thumbnailUrl} alt="" fill sizes="48px" className={styles.fanThumbnailImage} />
                  </span>
                ))}
              </span>
              <span className={styles.caption}>
                <h3 className={styles.title}>{collection.title}</h3>
                <p className={styles.description}>{collection.description}</p>
              </span>
            </Link>
          </div>
        ))}
      </HorizontalRail>
    </section>
  );
}
