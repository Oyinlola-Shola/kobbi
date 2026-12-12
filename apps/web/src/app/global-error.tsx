"use client";

import { Inter } from "next/font/google";
import "@/styles/globals.css";
import { ErrorBrandBar } from "@/components/errors/ErrorBrandBar";
import { RouteErrorView } from "@/components/errors/RouteErrorView";

const interFont = Inter({ subsets: ["latin"], weight: ["400", "600", "700"], variable: "--font-inter", display: "swap" });

export default function GlobalErrorBoundary({ error, retry, reset }: { error: unknown; retry?: () => void; reset?: () => void }) {
  return (
    <html lang="en" className={interFont.variable}>
      <body>
        <ErrorBrandBar />
        <RouteErrorView error={error} retry={retry} reset={reset} />
      </body>
    </html>
  );
}
