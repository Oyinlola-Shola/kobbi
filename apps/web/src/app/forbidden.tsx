import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { MarketplaceShell } from "@/components/layouts/MarketplaceShell";

export default function RootForbidden() {
  return (
    <MarketplaceShell>
      <ErrorScreen kind="403" />
    </MarketplaceShell>
  );
}
