import type { Metadata } from "next";
import { SellerLandingPage } from "@/features/information/components/SellerLandingPage";

export const metadata: Metadata = { title: "Sell on Kobbi" };

export default function SellOnKobbiPage() {
  return <SellerLandingPage />;
}
