"use client";

import { ErrorBrandBar } from "@/components/errors/ErrorBrandBar";
import { RouteErrorView } from "@/components/errors/RouteErrorView";

export default function RootErrorBoundary({ error, retry, reset }: { error: unknown; retry?: () => void; reset?: () => void }) {
  return (
    <>
      <ErrorBrandBar />
      <RouteErrorView error={error} retry={retry} reset={reset} />
    </>
  );
}
