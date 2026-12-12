import type { Metadata } from "next";
import { SavedItemsPage } from "@/features/account/components/SavedItemsPage";

export const metadata: Metadata = { title: "Saved items" };

export default function BuyerSavedItemsPage() {
  return <SavedItemsPage />;
}
