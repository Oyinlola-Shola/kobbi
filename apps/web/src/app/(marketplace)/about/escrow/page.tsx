import type { Metadata } from "next";
import { EscrowPage } from "@/features/information/components/EscrowPage";

export const metadata: Metadata = { title: "How escrow protects you" };

export default function EscrowExplanationPage() {
  return <EscrowPage />;
}
