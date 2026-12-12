import type { ReactNode } from "react";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function SellerLayout({ children }: { children: ReactNode }) {
  return <MarketplaceShell>{children}</MarketplaceShell>;
}
