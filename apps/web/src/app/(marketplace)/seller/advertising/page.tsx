import type { Metadata } from "next";
import { SellerAdvertisingPage } from "@/features/information/components/SellerAdvertisingPage";

export const metadata: Metadata = { title: "Advertise on Kobbi" };

export default function AdvertiseOnKobbiPage() {
  return <SellerAdvertisingPage />;
}
