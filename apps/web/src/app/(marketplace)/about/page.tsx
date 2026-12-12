import type { Metadata } from "next";
import { AboutPage } from "@/features/information/components/AboutPage";

export const metadata: Metadata = { title: "About Kobbi" };

export default function AboutKobbiPage() {
  return <AboutPage />;
}
