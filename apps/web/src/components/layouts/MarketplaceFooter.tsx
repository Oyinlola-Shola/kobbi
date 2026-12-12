import Link from "next/link";
import { KobbiLogo } from "../ui/KobbiLogo";
import styles from "./MarketplaceFooter.module.css";

const footerLinkGroups = [
  { title: "Learn more", links: [{ label: "What is Kobbi?", href: "/about" }, { label: "Why trust Kobbi?", href: "/about/trust" }, { label: "How escrow protects you", href: "/about/escrow" }, { label: "Help center", href: "/help" }] },
  { title: "Get started", links: [{ label: "Open a store", href: "/seller" }, { label: "Seller fees", href: "/seller/fees" }, { label: "Advertise on Kobbi", href: "/seller/advertising" }] },
  { title: "Social", links: [{ label: "Instagram", href: "/social/instagram" }] },
  { title: "Legal", links: [{ label: "Terms of Service", href: "/legal/terms" }, { label: "Privacy Policy", href: "/legal/privacy" }, { label: "Your Privacy Choices", href: "/legal/privacy-choices" }] },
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
          <nav key={linkGroup.title} aria-label={linkGroup.title} className={styles.linkGroup}>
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
      <div className={styles.bottomRow}>
        <p>© Kobbi 2026</p>
        <Link href="/language" className={styles.bottomLink}>
          Language
        </Link>
      </div>
    </footer>
  );
}
