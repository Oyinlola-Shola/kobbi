import type { Metadata } from "next";
import { AuthenticationPageFrame } from "@/features/authentication/components/AuthenticationPageFrame";
import { SignUpForm } from "@/features/authentication/components/SignUpForm";

export const metadata: Metadata = { title: "Create an account", robots: { index: false } };

export default function SignUpPage() {
  return (
    <AuthenticationPageFrame>
      <SignUpForm />
    </AuthenticationPageFrame>
  );
}
