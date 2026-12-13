"use client";

import { useRouter } from "next/navigation";
import { type FormEvent, useState } from "react";
import { signInWithPassword } from "@/services/authenticationApi";
import { authenticateMockAccount, MockAuthenticationError } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { describeAuthenticationFailure } from "../api/describeAuthenticationFailure";
import { readRedirectPathAfterAuthentication } from "../api/readRedirectPathAfterAuthentication";
import { validateAuthenticatorCode, validateCurrentPassword, validateEmailAddress } from "../schemas/authenticationFormValidation";

export type SignInStep = "email" | "password" | "authenticatorCode";

export function useSignInFlow() {
  const router = useRouter();
  const [step, setStep] = useState<SignInStep>("email");
  const [emailAddress, setEmailAddress] = useState("");
  const [password, setPassword] = useState("");
  const [authenticatorCode, setAuthenticatorCode] = useState("");
  const [fieldMessages, setFieldMessages] = useState<Record<string, string>>({});
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [turnstileToken, setTurnstileToken] = useState("");
  const [turnstileResetCount, setTurnstileResetCount] = useState(0);

  function showMessages(nextFieldMessages: Record<string, string>, nextFormMessage: string | null = null) {
    setFieldMessages(nextFieldMessages);
    setFormMessage(nextFormMessage);
  }

  function continueWithEmail() {
    const emailMessage = validateEmailAddress(emailAddress);
    if (emailMessage) {
      showMessages({ email: emailMessage });
      return;
    }
    showMessages({});
    setStep("password");
  }

  function changeEmailAddress() {
    showMessages({});
    setPassword("");
    setAuthenticatorCode("");
    setStep("email");
  }

  async function submitCredentials() {
    const isSendingAuthenticatorCode = step === "authenticatorCode";
    const validationMessage = isSendingAuthenticatorCode ? validateAuthenticatorCode(authenticatorCode) : validateCurrentPassword(password);
    if (validationMessage) {
      showMessages(isSendingAuthenticatorCode ? { code: validationMessage } : { password: validationMessage });
      return;
    }
    showMessages({});
    setIsSubmitting(true);
    try {
      await signInWithPassword({
        email: emailAddress.trim(),
        password,
        turnstileToken,
        ...(isSendingAuthenticatorCode ? { code: authenticatorCode } : {}),
      });
      const dashboardPath = catalogDataSource === "mock" ? authenticateMockAccount(emailAddress, password).dashboardPath : "/";
      router.replace(readRedirectPathAfterAuthentication(dashboardPath));
    } catch (failure) {
      if (failure instanceof MockAuthenticationError) {
        setIsSubmitting(false);
        showMessages({ password: failure.message });
        return;
      }
      const authenticationFailure = describeAuthenticationFailure(failure, isSendingAuthenticatorCode);
      setTurnstileResetCount((resetCount) => resetCount + 1);
      setIsSubmitting(false);
      if (authenticationFailure.requiresAuthenticatorCode) {
        setStep("authenticatorCode");
        return;
      }
      const { email: emailMessage, ...otherFieldMessages } = authenticationFailure.fieldMessages;
      showMessages(otherFieldMessages, authenticationFailure.formMessage ?? emailMessage ?? null);
    }
  }

  function submitCurrentStep(submitEvent: FormEvent<HTMLFormElement>) {
    submitEvent.preventDefault();
    if (isSubmitting) {
      return;
    }
    if (step === "email") {
      continueWithEmail();
      return;
    }
    void submitCredentials();
  }

  return {
    step,
    emailAddress,
    setEmailAddress,
    password,
    setPassword,
    authenticatorCode,
    setAuthenticatorCode,
    fieldMessages,
    formMessage,
    isSubmitting,
    setTurnstileToken,
    turnstileResetCount,
    changeEmailAddress,
    submitCurrentStep,
  };
}
