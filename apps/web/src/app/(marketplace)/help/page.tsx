import type { Metadata } from "next";
import { HelpCenter } from "@/features/information/components/HelpCenter";

export const metadata: Metadata = { title: "Help center" };

export default function HelpCenterPage() {
  return <HelpCenter />;
}
