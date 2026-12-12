import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootUnauthorized() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="401" />
    </MarketplaceShell>
  );
}
