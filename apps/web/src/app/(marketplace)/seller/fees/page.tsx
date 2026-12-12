import type { Metadata } from "next";
import { SellerFeesPage } from "@/features/information/components/SellerFeesPage";

export const metadata: Metadata = { title: "Seller fees" };

export default function SellerFeesInformationPage() {
  return <SellerFeesPage />;
}
