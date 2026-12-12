import type { Metadata } from "next";
import { TrustPage } from "@/features/information/components/TrustPage";

export const metadata: Metadata = { title: "Trust and safety" };

export default function TrustAndSafetyPage() {
  return <TrustPage />;
}
