import Link from "next/link";
import type { LegalDocument } from "../content/legalDocumentTypes";
import styles from "./LegalDocumentPage.module.css";

const legalDocumentLinks = [
  { label: "Terms of Service", href: "/legal/terms" },
  { label: "Privacy Policy", href: "/legal/privacy" },
  { label: "Your Privacy Choices", href: "/legal/privacy-choices" },
];

export function LegalDocumentPage({ legalDocument, currentPath }: { legalDocument: LegalDocument; currentPath: string }) {
  return (
    <div className={styles.page}>
      <nav className={styles.documentSwitcher} aria-label="Legal documents">
        {legalDocumentLinks.map((documentLink) => (
          <Link
            key={documentLink.href}
            href={documentLink.href}
            className={styles.documentLink}
            aria-current={documentLink.href === currentPath ? "page" : undefined}
          >
            {documentLink.label}
          </Link>
        ))}
      </nav>
      <header className={styles.header}>
        <h1 className={styles.title}>{legalDocument.title}</h1>
        <p className={styles.summary}>{legalDocument.summary}</p>
        <p className={styles.draftNotice} role="note">
          Draft content. This page is a placeholder and will be replaced by text reviewed by Kobbi’s legal counsel. It is not yet a binding agreement.
        </p>
      </header>
      <div className={styles.layout}>
        <nav className={styles.tableOfContents} aria-label="On this page">
          <p className={styles.tableOfContentsTitle}>On this page</p>
          <ol className={styles.tableOfContentsList}>
            {legalDocument.sections.map((section) => (
              <li key={section.identifier}>
                <a href={`#${section.identifier}`} className={styles.tableOfContentsLink}>{section.heading}</a>
              </li>
            ))}
          </ol>
        </nav>
        <article className={styles.article}>
          {legalDocument.sections.map((section, sectionIndex) => (
            <section key={section.identifier} id={section.identifier} className={styles.section} aria-labelledby={`${section.identifier}-heading`}>
              <h2 id={`${section.identifier}-heading`} className={styles.sectionHeading}>
                {sectionIndex + 1}. {section.heading}
              </h2>
              {section.paragraphs.map((paragraph) => (
                <p key={paragraph} className={styles.paragraph}>{paragraph}</p>
              ))}
            </section>
          ))}
        </article>
      </div>
    </div>
  );
}
