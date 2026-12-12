"use client";

import { listAllMockProducts } from "@/features/products/api/getMockProducts";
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
  if (typeof error === "object" && error !== null && "httpStatusCode" in error && typeof error.httpStatusCode === "number") {
    return errorKindForStatusCode(error.httpStatusCode);
  }
  return "500";
}

export function pickSceneryProducts() {
  const products = listAllMockProducts();
  const step = Math.max(1, Math.floor(products.length / 9));
  return products.filter((_, productIndex) => productIndex % step === 0).slice(0, 9);
}

export function RouteErrorView({ error, retry, reset }: RouteErrorViewProps) {
  const referenceCode = error instanceof Error && "digest" in error && typeof error.digest === "string" ? error.digest : undefined;
  return <ErrorScreen kind={resolveErrorKind(error)} sceneryProducts={pickSceneryProducts()} referenceCode={referenceCode} onRetry={retry ?? reset} />;
}
