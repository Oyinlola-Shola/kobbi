import type { Metadata } from "next";
import { AccountPage } from "@/features/account/components/AccountPage";

export const metadata: Metadata = { title: "Your account" };

export default function BuyerAccountPage() {
  return <AccountPage />;
}
