import type { Metadata } from "next";
import { AuthenticationPageFrame } from "@/features/authentication/components/AuthenticationPageFrame";
import { ForgotPasswordForm } from "@/features/authentication/components/ForgotPasswordForm";

export const metadata: Metadata = { title: "Reset your password", robots: { index: false } };

export default function ForgotPasswordPage() {
  return (
    <AuthenticationPageFrame>
      <ForgotPasswordForm />
    </AuthenticationPageFrame>
  );
}
