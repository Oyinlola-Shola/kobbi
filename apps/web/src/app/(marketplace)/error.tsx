"use client";

import { RouteErrorView } from "@/components/errors/RouteErrorView";

export default function MarketplaceErrorBoundary({ error, retry, reset }: { error: unknown; retry?: () => void; reset?: () => void }) {
  return <RouteErrorView error={error} retry={retry} reset={reset} />;
}
