import type { Metadata } from "next";
import { LegalDocumentPage } from "@/features/information/components/LegalDocumentPage";
import { privacyChoicesDocument } from "@/features/information/content/privacyChoicesDocument";

export const metadata: Metadata = { title: privacyChoicesDocument.title };

export default function PrivacyChoicesPage() {
  return <LegalDocumentPage legalDocument={privacyChoicesDocument} currentPath="/legal/privacy-choices" />;
}
