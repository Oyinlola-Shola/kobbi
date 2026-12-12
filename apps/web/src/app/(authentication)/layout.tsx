import type { ReactNode } from "react";
import { AuthenticationTopBar } from "@/features/authentication/components/AuthenticationTopBar";

export default function AuthenticationLayout({ children }: { children: ReactNode }) {
  return (
    <>
      <AuthenticationTopBar />
      <main id="main-content">{children}</main>
    </>
  );
}
