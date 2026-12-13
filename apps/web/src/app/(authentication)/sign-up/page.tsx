import type { Metadata } from "next";
import { AuthenticationPageFrame } from "@/features/authentication/components/AuthenticationPageFrame";
import { SignUpForm } from "@/features/authentication/components/SignUpForm";
import { GuestOnlyAuthentication } from "@/features/authentication/components/GuestOnlyAuthentication";

export const metadata: Metadata = { title: "Create an account", robots: { index: false } };

export default function SignUpPage() {
  return (
    <GuestOnlyAuthentication>
      <AuthenticationPageFrame>
        <SignUpForm />
      </AuthenticationPageFrame>
    </GuestOnlyAuthentication>
  );
}
