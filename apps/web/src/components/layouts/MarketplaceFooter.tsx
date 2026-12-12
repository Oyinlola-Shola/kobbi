import Link from "next/link";
import { FooterWordmark } from "./FooterWordmark";
import styles from "./MarketplaceFooter.module.css";

const footerLinkGroups = [
  { title: "Shop", links: [{ label: "Explore", href: "/categories/home" }, { label: "Deals", href: "/deals" }, { label: "Your cart", href: "/carts" }] },
  { title: "Sell", links: [{ label: "Open a store", href: "/seller" }, { label: "Seller fees", href: "/seller/fees" }, { label: "Advertise on Kobbi", href: "/seller/advertising" }] },
  { title: "Learn", links: [{ label: "What is Kobbi?", href: "/about" }, { label: "How escrow protects you", href: "/about/escrow" }, { label: "Help center", href: "/help" }] },
  { title: "Legal", links: [{ label: "Terms of Service", href: "/legal/terms" }, { label: "Privacy Policy", href: "/legal/privacy" }, { label: "Your Privacy Choices", href: "/legal/privacy-choices" }] },
];

export function MarketplaceFooter() {
  return (
    <footer className={styles.footer}>
      <div className={styles.headlineRow}>
        <p className={styles.headline}>Shop independent stores. Pay safely with escrow.</p>
        <Link href="/seller" className={styles.callToAction}>
          Open a store
        </Link>
      </div>
      <div className={styles.linkRow}>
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
        <div className={styles.contactGroups}>
          <nav aria-label="Follow" className={styles.linkGroup}>
            <p className={styles.groupTitle}>Follow</p>
            <ul className={styles.linkList}>
              <li>
                <Link href="/social/instagram" className={styles.footerLink}>Instagram</Link>
              </li>
            </ul>
          </nav>
          <div className={styles.linkGroup}>
            <p className={styles.groupTitle}>Based in</p>
            <p className={styles.contactText}>Lagos, Nigeria</p>
          </div>
        </div>
      </div>
      <FooterWordmark />
      <div className={styles.bottomRow}>
        <p>© 2026 Kobbi. All rights reserved.</p>
        <Link href="/language" className={styles.footerLink}>Language</Link>
      </div>
    </footer>
  );
}
