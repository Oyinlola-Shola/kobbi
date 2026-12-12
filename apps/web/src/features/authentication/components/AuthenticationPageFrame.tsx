import Link from "next/link";
import type { ReactNode } from "react";
import { ChevronDownIcon } from "@/components/ui/Icons";
import { AuthenticationShowcasePanel } from "./AuthenticationShowcasePanel";
import styles from "./AuthenticationPageFrame.module.css";

export function AuthenticationPageFrame({ children }: { children: ReactNode }) {
  return (
    <div className={styles.frame}>
      <AuthenticationShowcasePanel />
      <div className={styles.formColumn}>
        <div className={styles.formContent}>
          {children}
          <p className={styles.legalNote}>
            By continuing, you agree to Kobbi’s <Link href="/legal/terms" className={styles.legalLink}>Terms</Link> and{" "}
            <Link href="/legal/privacy" className={styles.legalLink}>Privacy Policy</Link>.
          </p>
        </div>
        <Link href="/language" className={styles.languageLink}>
          English
          <ChevronDownIcon size={14} />
        </Link>
      </div>
    </div>
  );
}
