import Image from "next/image";
import Link from "next/link";
import type { CategoryLinkTile } from "@kobbi/api-contracts";
import styles from "./CategoryHeader.module.css";

type CategoryHeaderProps = {
  categoryName: string;
  subcategoryPills: CategoryLinkTile[];
};

export function CategoryHeader({ categoryName, subcategoryPills }: CategoryHeaderProps) {
  return (
    <header className={styles.header}>
      <h1 className={styles.title}>{categoryName}</h1>
      <nav aria-label="Breadcrumb">
        <ol className={styles.breadcrumb}>
          <li>
            <Link href="/" className={styles.breadcrumbLink}>All categories</Link>
          </li>
          <li aria-current="page">{categoryName}</li>
        </ol>
      </nav>
      {subcategoryPills.length > 0 ? (
        <nav aria-label={`${categoryName} subcategories`} className={styles.pills}>
          {subcategoryPills.map((pill) => (
            <Link key={`${pill.href}-${pill.title}`} href={pill.href} className={styles.pill}>
              <span className={styles.pillImage}>
                {pill.imageUrl ? <Image src={pill.imageUrl} alt="" fill sizes="32px" /> : null}
              </span>
              {pill.title}
            </Link>
          ))}
        </nav>
      ) : null}
    </header>
  );
}
