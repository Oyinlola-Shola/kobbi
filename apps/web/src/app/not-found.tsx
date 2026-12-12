import type { Metadata } from "next";
import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickSceneryProducts } from "@/components/errors/RouteErrorView";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export const metadata: Metadata = { title: "Page not found" };

export default function RootNotFound() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="404" sceneryProducts={pickSceneryProducts()} />
    </MarketplaceShell>
  );
}
