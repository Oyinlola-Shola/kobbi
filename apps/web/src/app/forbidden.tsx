import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickSceneryProducts } from "@/components/errors/RouteErrorView";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootForbidden() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="403" sceneryProducts={pickSceneryProducts()} />
    </MarketplaceShell>
  );
}
