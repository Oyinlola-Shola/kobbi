import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickMockSceneryProducts } from "@/features/products/api/getMockProducts";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootForbidden() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="403" sceneryProducts={pickMockSceneryProducts()} />
    </MarketplaceShell>
  );
}
