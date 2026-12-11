import Link from "next/link";
import { KobbiLogo } from "../ui/KobbiLogo";
import styles from "./MarketplaceFooter.module.css";

const footerLinkGroups = [
  { title: "Learn more", links: [{ label: "What is Kobbi?", href: "/about" }, { label: "How escrow protects you", href: "/about/escrow" }, { label: "Help center", href: "/help" }] },
  { title: "Sell on Kobbi", links: [{ label: "Open a store", href: "/seller" }, { label: "Seller fees", href: "/seller/fees" }, { label: "Advertise", href: "/seller/advertising" }] },
  { title: "Social", links: [{ label: "Instagram", href: "/social/instagram" }, { label: "X", href: "/social/x" }] },
  { title: "Legal", links: [{ label: "Terms of Service", href: "/legal/terms" }, { label: "Privacy Policy", href: "/legal/privacy" }] },
];

export function MarketplaceFooter() {
  return (
    <footer className={styles.footer}>
      <div className={styles.brand}>
        <KobbiLogo className={styles.logo} title="Kobbi" />
        <p className={styles.tagline}>Shopping from independent stores, protected by escrow.</p>
      </div>
      <div className={styles.linkGroups}>
        {footerLinkGroups.map((linkGroup) => (
          <nav key={linkGroup.title} aria-label={linkGroup.title}>
            <p className={styles.groupTitle}>{linkGroup.title}</p>
            <ul className={styles.linkList}>
              {linkGroup.links.map((footerLink) => (
                <li key={footerLink.href}>
                  <Link href={footerLink.href} className={styles.footerLink}>
                    {footerLink.label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        ))}
      </div>
      <div className={styles.appBadges}>
        <Link href="/apps/ios" className={styles.appBadge}>Download on the App Store</Link>
        <Link href="/apps/android" className={styles.appBadge}>Get it on Google Play</Link>
      </div>
      <div className={styles.bottomRow}>
        <span>© Kobbi</span>
        <Link href="/language" className={styles.footerLink}>Language</Link>
      </div>
    </footer>
  );
}
