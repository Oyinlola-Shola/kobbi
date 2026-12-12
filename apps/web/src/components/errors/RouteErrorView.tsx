"use client";

import { listAllMockProducts } from "@/features/products/api/getMockProducts";
import { KobbiApiRequestError } from "@/services/apiClient";
import { errorKindForStatusCode, type ErrorKind } from "./errorCatalog";
import { ErrorScreen } from "./ErrorScreen";

type RouteErrorViewProps = {
  error: unknown;
  retry?: () => void;
  reset?: () => void;
};

function resolveErrorKind(error: unknown): ErrorKind {
  if (typeof navigator !== "undefined" && !navigator.onLine) {
    return "offline";
  }
  if (error instanceof KobbiApiRequestError) {
    return errorKindForStatusCode(error.httpStatusCode);
  }
  return "500";
}

export function RouteErrorView({ error, retry, reset }: RouteErrorViewProps) {
  const referenceCode = error instanceof Error && "digest" in error && typeof error.digest === "string" ? error.digest : undefined;
  return <ErrorScreen kind={resolveErrorKind(error)} sceneryProducts={listAllMockProducts().slice(0, 9)} referenceCode={referenceCode} onRetry={retry ?? reset} />;
}
