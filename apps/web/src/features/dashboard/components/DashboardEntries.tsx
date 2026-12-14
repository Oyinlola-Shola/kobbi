"use client";

import type { DashboardEntry } from "@kobbi/api-contracts";
import Link from "next/link";
import { useState } from "react";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { productPath } from "@/utils/productPath";
import type { AdminInspectionGuidance } from "../types";
import styles from "./DashboardRecords.module.css";

type DashboardEntriesProps = {
  entries: DashboardEntry[];
  search: string;
  status: string;
  isOrderPreview?: boolean;
  inspection?: AdminInspectionGuidance;
  entryLinks?: Record<string, string>;
  isPreview?: boolean;
};

function formatUpdatedAt(value: string): string {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat("en-NG", { dateStyle: "medium" }).format(date);
}

export function DashboardEntries({ entries, search, status, isOrderPreview = false, inspection, entryLinks, isPreview = false }: DashboardEntriesProps) {
  const query = search.trim().toLocaleLowerCase();
  const filteredEntries = entries.filter((entry) => {
    const matchesSearch = !query || [entry.reference, entry.title, entry.subtitle, entry.statusLabel, entry.detail].some((value) => value.toLocaleLowerCase().includes(query));
    return matchesSearch && (!status || entry.status === status);
  });
  if (filteredEntries.length === 0) {
    return <p className={styles.emptyState}>{entries.length ? "No rows match these filters. Try a different search or status." : "Nothing to show in this view yet."}</p>;
  }

  return (
    <ul className={styles.entryList}>
      {filteredEntries.map((entry) => (
        <DashboardEntryRow key={entry.id} entry={entry} isOrderPreview={isOrderPreview} inspection={inspection} href={entryLinks?.[entry.id]} isPreview={isPreview} />
      ))}
    </ul>
  );
}

function DashboardEntryRow({ entry, isOrderPreview, inspection, href, isPreview }: { entry: DashboardEntry; isOrderPreview: boolean; inspection?: AdminInspectionGuidance; href?: string; isPreview: boolean }) {
  const [isOpen, setIsOpen] = useState(false);
  return (
    <li className={styles.entry}>
      <button
        type="button"
        className={styles.entryButton}
        aria-expanded={isOpen}
        aria-controls={`dashboard-entry-${entry.id}`}
        onClick={() => setIsOpen(!isOpen)}
      >
        <span className={styles.entryMain}>
          <span className={styles.entryReference}>{entry.reference}</span>
          <span className={styles.entryTitle}>{entry.title}</span>
          <span className={styles.entrySubtitle}>{entry.subtitle}</span>
          {isOrderPreview ? <span className={styles.entrySubtitle}>Open order preview</span> : null}
        </span>
        <span className={styles.entryMeta}>
          <span className={styles.status} data-status={entry.status}>{entry.statusLabel}</span>
          <span className={styles.entryAmount}>{entry.amount ? formatMinorCurrencyAmount(entry.amount) : formatUpdatedAt(entry.updatedAt)}</span>
        </span>
      </button>
      {isOpen ? (
        <div className={styles.entryDetail} id={`dashboard-entry-${entry.id}`}>
          {isOrderPreview ? <strong>Order preview · read only</strong> : null}
          <p>{isPreview ? entry.detail.replaceAll("demo", "preview").replaceAll("Demo", "Preview") : entry.detail}</p>
          <span>Updated {formatUpdatedAt(entry.updatedAt)}</span>
          {entry.amount ? <strong>{formatMinorCurrencyAmount(entry.amount)}</strong> : null}
          {isOrderPreview && !entry.amount ? <span>Amount unavailable</span> : null}
          {entry.orderItems?.length ? <ul>
            {entry.orderItems.map((item) => <li key={item.productId}>
              <Link href={productPath({ storeSlug: encodeURIComponent(item.storeSlug), slug: encodeURIComponent(item.productSlug) })}>View product: {item.title}</Link>
              <p>Qty {item.quantity} · {formatMinorCurrencyAmount(item.unitPrice)} each at purchase</p>
            </li>)}
          </ul> : null}
          {isOrderPreview ? <p>Delivery address, payment details and receipt or review eligibility are not available in this preview.</p> : null}
          {inspection ? <p>{inspection.detailLimit}</p> : null}
          {href ? <Link href={href}>Open related workspace section</Link> : null}
        </div>
      ) : null}
    </li>
  );
}
