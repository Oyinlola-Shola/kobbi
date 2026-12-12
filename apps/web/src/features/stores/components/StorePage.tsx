import type { CSSProperties } from "react";
import type { StoreProfile } from "@kobbi/api-contracts";
import { StoreCatalog } from "./StoreCatalog";
import { StoreHeader } from "./StoreHeader";
import styles from "./StorePage.module.css";

type StorePageProps = {
  store: StoreProfile;
  shopAllImageUrl: string;
};

export function StorePage({ store, shopAllImageUrl }: StorePageProps) {
  const frameStyle = { "--store-page-color": store.pageColor, "--store-glass-color": store.glassColor } as CSSProperties;
  return (
    <main className={styles.storeFrame} style={frameStyle}>
      <StoreHeader store={store} />
      <StoreCatalog store={store} shopAllImageUrl={shopAllImageUrl} />
    </main>
  );
}
