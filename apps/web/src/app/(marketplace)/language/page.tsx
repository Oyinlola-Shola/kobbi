import type { Metadata } from "next";
import { LanguagePickerPage } from "@/features/information/components/LanguagePickerPage";

export const metadata: Metadata = { title: "Language" };

export default function LanguageSelectionPage() {
  return <LanguagePickerPage />;
}
