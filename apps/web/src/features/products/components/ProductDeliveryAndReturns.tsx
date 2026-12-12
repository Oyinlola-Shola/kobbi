"use client";

import { useState } from "react";
import { ChevronDownIcon } from "@/components/ui/Icons";
import styles from "./ProductDetailSections.module.css";

type ProductDeliveryAndReturnsProps = {
  storeName: string;
};

export function ProductDeliveryAndReturns({ storeName }: ProductDeliveryAndReturnsProps) {
  const [openPolicy, setOpenPolicy] = useState<string | null>(null);
  const policies = [
    { title: "Return policy", body: `${storeName} accepts returns within 14 days of delivery. Your payment stays in escrow until you confirm the order arrived as described.` },
    { title: "Shipping policy", body: `${storeName} ships from Lagos within 1 to 3 business days. You'll get tracking updates in your Kobbi orders.` },
  ];
  return (
    <div className={styles.policies}>
      {policies.map((policy) => (
        <div key={policy.title} className={styles.policy}>
          <button type="button" className={styles.policyTrigger} aria-expanded={openPolicy === policy.title} onClick={() => setOpenPolicy((previousPolicy) => (previousPolicy === policy.title ? null : policy.title))}>
            {policy.title}
            <ChevronDownIcon size={16} className={openPolicy === policy.title ? styles.policyChevronOpen : styles.policyChevron} />
          </button>
          {openPolicy === policy.title ? <p className={styles.policyBody}>{policy.body}</p> : null}
        </div>
      ))}
    </div>
  );
}
