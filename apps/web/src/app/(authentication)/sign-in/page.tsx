import type { Metadata } from "next";
import { AuthenticationPageFrame } from "@/features/authentication/components/AuthenticationPageFrame";
import { SignInForm } from "@/features/authentication/components/SignInForm";
import { GuestOnlyAuthentication } from "@/features/authentication/components/GuestOnlyAuthentication";

export const metadata: Metadata = { title: "Sign in", robots: { index: false } };

export default function SignInPage() {
  return (
    <GuestOnlyAuthentication>
      <AuthenticationPageFrame>
        <SignInForm />
      </AuthenticationPageFrame>
    </GuestOnlyAuthentication>
  );
}
