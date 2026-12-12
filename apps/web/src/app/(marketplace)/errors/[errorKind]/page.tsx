import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { errorCatalog, errorKinds, type ErrorKind } from "@/components/errors/errorCatalog";
import { ErrorScreen } from "@/components/errors/ErrorScreen";
import { pickMockSceneryProducts } from "@/features/products/api/getMockProducts";
import { PageSkeleton } from "@/components/ui/PageSkeleton";

export const metadata: Metadata = { title: "Error", robots: { index: false, follow: false } };

export function generateStaticParams() {
  return errorKinds.map((errorKind) => ({ errorKind }));
}

async function ErrorPreviewContent({ params }: { params: PageProps<"/errors/[errorKind]">["params"] }) {
  const { errorKind } = await params;
  if (!(errorKind in errorCatalog)) {
    notFound();
  }
  return <ErrorScreen kind={errorKind as ErrorKind} sceneryProducts={pickMockSceneryProducts()} />;
}

export default function ErrorPreviewPage({ params }: PageProps<"/errors/[errorKind]">) {
  return (
    <Suspense fallback={<PageSkeleton label="Loading" />}>
      <ErrorPreviewContent params={params} />
    </Suspense>
  );
}
