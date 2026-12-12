import Link from "next/link";
import type { ReactNode } from "react";
import styles from "./InformationPage.module.css";

export type InformationLink = { label: string; href: string };

export type InformationCard = { title: string; body: string };

type InformationHeroProps = {
  eyebrow: string;
  title: string;
  lead: string;
  primaryLink?: InformationLink;
  secondaryLink?: InformationLink;
};

export function InformationPageContainer({ children }: { children: ReactNode }) {
  return <div className={styles.page}>{children}</div>;
}

export function InformationHero({ eyebrow, title, lead, primaryLink, secondaryLink }: InformationHeroProps) {
  return (
    <header className={styles.hero}>
      <p className={styles.eyebrow}>{eyebrow}</p>
      <h1 className={styles.heroTitle}>{title}</h1>
      <p className={styles.heroLead}>{lead}</p>
      {primaryLink || secondaryLink ? (
        <div className={styles.heroActions}>
          {primaryLink ? <Link href={primaryLink.href} className={styles.lightButton}>{primaryLink.label}</Link> : null}
          {secondaryLink ? <Link href={secondaryLink.href} className={styles.ghostButton}>{secondaryLink.label}</Link> : null}
        </div>
      ) : null}
    </header>
  );
}

type InformationSectionProps = {
  identifier: string;
  title: string;
  lead?: string;
  children: ReactNode;
};

export function InformationSection({ identifier, title, lead, children }: InformationSectionProps) {
  return (
    <section className={styles.section} aria-labelledby={identifier}>
      <div className={styles.sectionHeader}>
        <h2 id={identifier} className={styles.sectionTitle}>{title}</h2>
        {lead ? <p className={styles.sectionLead}>{lead}</p> : null}
      </div>
      {children}
    </section>
  );
}

export function InformationCardGrid({ cards, numbered = false }: { cards: InformationCard[]; numbered?: boolean }) {
  return (
    <ul className={styles.cardGrid}>
      {cards.map((card, cardIndex) => (
        <li key={card.title} className={styles.card}>
          {numbered ? <span className={styles.cardIndex} aria-hidden="true">{cardIndex + 1}</span> : null}
          <h3 className={styles.cardTitle}>{card.title}</h3>
          <p className={styles.cardBody}>{card.body}</p>
        </li>
      ))}
    </ul>
  );
}

type InformationCallToActionProps = {
  title: string;
  body: string;
  link: InformationLink;
};

export function InformationCallToAction({ title, body, link }: InformationCallToActionProps) {
  return (
    <aside className={styles.callToAction}>
      <div>
        <p className={styles.callToActionTitle}>{title}</p>
        <p className={styles.callToActionBody}>{body}</p>
      </div>
      <Link href={link.href} className={styles.brandButton}>{link.label}</Link>
    </aside>
  );
}

export function InformationPanel({ children }: { children: ReactNode }) {
  return <div className={styles.panel}>{children}</div>;
}
