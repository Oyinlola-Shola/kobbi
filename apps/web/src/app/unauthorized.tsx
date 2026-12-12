import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickSceneryProducts } from "@/components/errors/RouteErrorView";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootUnauthorized() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="401" sceneryProducts={pickSceneryProducts()} />
    </MarketplaceShell>
  );
}
