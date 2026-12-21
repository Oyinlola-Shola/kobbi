import Image from "next/image";
import Link from "next/link";
import { ArrowRightIcon } from "@/components/ui/Icons";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import type { CategoryLinkTile } from "@kobbi/api-contracts";
import styles from "./CategorySections.module.css";

type CategoryTileRailProps = {
  tiles: CategoryLinkTile[];
  ariaLabel: string;
};

export function CategoryTileRail({ tiles, ariaLabel }: CategoryTileRailProps) {
  if (tiles.length === 0) {
    return null;
  }
  return (
    <section aria-label={ariaLabel}>
      <HorizontalRail gap={8}>
        {tiles.map((tile) => (
          <Link key={tile.title} href={tile.href} className={styles.editorialTile}>
            {tile.imageUrl ? <Image src={tile.imageUrl} alt="" fill sizes="400px" className={styles.tileImage} /> : null}
            <span className={styles.editorialText}>
              <span className={styles.editorialTitle}>{tile.title}</span>
              {tile.description ? <span className={styles.editorialDescription}>{tile.description}</span> : null}
            </span>
            <span className={styles.editorialArrow} aria-hidden="true">
              <ArrowRightIcon size={16} />
            </span>
          </Link>
        ))}
      </HorizontalRail>
    </section>
  );
}
