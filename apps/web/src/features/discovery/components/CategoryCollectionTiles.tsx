import Image from "next/image";
import Link from "next/link";
import { SectionHeading } from "@/features/marketplace/components/SectionHeading";
import type { CategoryLinkTile } from "@kobbi/api-contracts";
import styles from "./CategorySections.module.css";

type CategoryCollectionTilesProps = {
  title: string;
  tiles: CategoryLinkTile[];
  tileColor: string;
};

export function CategoryCollectionTiles({ title, tiles, tileColor }: CategoryCollectionTilesProps) {
  if (tiles.length === 0) {
    return null;
  }
  return (
    <section className={styles.paddedSection} aria-labelledby="category-collections-heading">
      <SectionHeading headingIdentifier="category-collections-heading" title={title} />
      <div className={styles.collectionTiles}>
        {tiles.map((tile) => (
          <Link key={`${tile.href}-${tile.title}`} href={tile.href} className={styles.collectionTile} style={{ backgroundColor: tileColor }}>
            {tile.imageUrl ? <Image src={tile.imageUrl} alt="" fill sizes="300px" className={styles.collectionTileImage} /> : null}
            <span className={styles.collectionTileLabel}>{tile.title}</span>
          </Link>
        ))}
      </div>
    </section>
  );
}
