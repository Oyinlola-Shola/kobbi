"use client";

import Link from "next/link";
import { useState } from "react";
import { LinkIcon } from "@/components/ui/Icons";
import styles from "./ProductDetailSections.module.css";

type ProductDeliveryAndReturnsProps = {
  storeName: string;
  storeSlug: string;
};

export function ProductDeliveryAndReturns({ storeName, storeSlug }: ProductDeliveryAndReturnsProps) {
  const [openPolicyTitle, setOpenPolicyTitle] = useState<string | null>(null);
  const policies = [
    { title: "Return policy", body: `${storeName} accepts returns within 14 days of delivery. Your payment stays in escrow until you confirm the order arrived as described.` },
    { title: "Shipping policy", body: `${storeName} ships from Lagos within 1 to 3 business days. You'll get tracking updates in your Kobbi orders.` },
  ];
  const openPolicy = policies.find((policy) => policy.title === openPolicyTitle);
  return (
    <div className={styles.policies}>
      <div className={styles.policyButtons}>
        {policies.map((policy) => (
          <button key={policy.title} type="button" className={`${styles.pillButton} ${styles.largePillButton}`} aria-expanded={openPolicyTitle === policy.title} onClick={() => setOpenPolicyTitle((previousTitle) => (previousTitle === policy.title ? null : policy.title))}>
            {policy.title}
          </button>
        ))}
      </div>
      {openPolicy ? <p className={styles.policyBody}>{openPolicy.body}</p> : null}
      <Link href={`/stores/${storeSlug}`} className={`${styles.pillButton} ${styles.largePillButton} ${styles.visitStoreButton}`}>
        <LinkIcon size={16} />
        Visit {storeName}
      </Link>
    </div>
  );
}
