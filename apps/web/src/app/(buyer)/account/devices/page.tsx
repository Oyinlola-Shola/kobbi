import type { Metadata } from "next";
import { AuthenticationDevicesPage } from "@/features/account/components/AuthenticationDevicesPage";

export const metadata: Metadata = { title: "Signed-in devices" };

export default function BuyerAuthenticationDevicesPage() {
  return <AuthenticationDevicesPage />;
}
