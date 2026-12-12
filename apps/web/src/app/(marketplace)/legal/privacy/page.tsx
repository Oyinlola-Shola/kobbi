import type { Metadata } from "next";
import { LegalDocumentPage } from "@/features/information/components/LegalDocumentPage";
import { privacyPolicyDocument } from "@/features/information/content/privacyPolicyDocument";

export const metadata: Metadata = { title: privacyPolicyDocument.title };

export default function PrivacyPolicyPage() {
  return <LegalDocumentPage legalDocument={privacyPolicyDocument} currentPath="/legal/privacy" />;
}
