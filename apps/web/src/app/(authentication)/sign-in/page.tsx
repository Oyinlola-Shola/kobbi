import type { Metadata } from "next";
import { AuthenticationPageFrame } from "@/features/authentication/components/AuthenticationPageFrame";
import { SignInForm } from "@/features/authentication/components/SignInForm";

export const metadata: Metadata = { title: "Sign in", robots: { index: false } };

export default function SignInPage() {
  return (
    <AuthenticationPageFrame>
      <SignInForm />
    </AuthenticationPageFrame>
  );
}
