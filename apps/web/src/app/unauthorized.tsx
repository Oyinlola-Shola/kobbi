import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickMockSceneryProducts } from "@/features/products/api/getMockProducts";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootUnauthorized() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="401" sceneryProducts={pickMockSceneryProducts()} />
    </MarketplaceShell>
  );
}
