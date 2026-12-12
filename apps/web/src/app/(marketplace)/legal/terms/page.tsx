import type { Metadata } from "next";
import { LegalDocumentPage } from "@/features/information/components/LegalDocumentPage";
import { termsOfServiceDocument } from "@/features/information/content/termsOfServiceDocument";

export const metadata: Metadata = { title: termsOfServiceDocument.title };

export default function TermsOfServicePage() {
  return <LegalDocumentPage legalDocument={termsOfServiceDocument} currentPath="/legal/terms" />;
}
