import Link from "next/link";
import { KobbiLogo } from "../ui/KobbiLogo";
import styles from "./ErrorBrandBar.module.css";

export function ErrorBrandBar() {
  return (
    <header className={styles.brandBar}>
      <Link href="/" className={styles.logoLink} aria-label="Kobbi home">
        <KobbiLogo className={styles.logo} />
      </Link>
    </header>
  );
}
