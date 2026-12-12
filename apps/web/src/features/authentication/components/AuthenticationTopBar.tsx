import Link from "next/link";
import { KobbiLogo } from "@/components/ui/KobbiLogo";
import styles from "./AuthenticationTopBar.module.css";

export function AuthenticationTopBar() {
  return (
    <header className={styles.topBar}>
      <Link href="/" className={styles.logoLink} aria-label="Kobbi home">
        <KobbiLogo className={styles.logo} />
      </Link>
    </header>
  );
}
