import Image from "next/image";
import Link from "next/link";
import type { CSSProperties } from "react";
import type { ProductSummary } from "@kobbi/api-contracts";
import styles from "./ErrorProductScenery.module.css";
import { productPath } from "@/utils/productPath";

type ErrorProductSceneryProps = {
  products: ProductSummary[];
};

export function ErrorProductScenery({ products }: ErrorProductSceneryProps) {
  const centerIndex = (products.length - 1) / 2;
  return (
    <section className={styles.scenery} aria-labelledby="error-scenery-heading">
      <h2 id="error-scenery-heading" className={styles.caption}>
        There&apos;s not much to see here.
        <br />
        But you can enjoy the scenery.
      </h2>
      <ul className={styles.row}>
        {products.map((product, productIndex) => {
          const offset = productIndex - centerIndex;
          const tileStyle = { "--tile-offset": offset, "--tile-distance": Math.abs(offset) } as CSSProperties;
          return (
            <li key={product.id} className={styles.tile} style={tileStyle}>
              <Link href={productPath(product)} className={styles.tileLink} aria-label={`${product.title} from ${product.storeName}`}>
                <Image src={product.imageUrl} alt="" fill sizes="200px" className={styles.tileImage} />
              </Link>
            </li>
          );
        })}
      </ul>
      <Link href="/" className={styles.homeLink}>
        Take me home.
      </Link>
    </section>
  );
}
