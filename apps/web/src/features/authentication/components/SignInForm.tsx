"use client";

import Link from "next/link";
import { useEffect, useRef } from "react";
import { type SignInStep, useSignInFlow } from "../hooks/useSignInFlow";
import { AuthenticationSubmitButton } from "./AuthenticationSubmitButton";
import { AuthenticationTextField } from "./AuthenticationTextField";
import { catalogDataSource } from "@/config/apiConfiguration";
import { TurnstileChallenge } from "./TurnstileChallenge";
import styles from "./AuthenticationForm.module.css";

const stepHeadings: Record<SignInStep, string> = {
  email: "Sign in to Kobbi",
  password: "Enter your password",
  authenticatorCode: "Enter your code",
};

export function SignInForm() {
  const signInFlow = useSignInFlow();
  const { step, fieldMessages } = signInFlow;
  const emailInputReference = useRef<HTMLInputElement>(null);
  const passwordInputReference = useRef<HTMLInputElement>(null);
  const codeInputReference = useRef<HTMLInputElement>(null);
  const previousStepReference = useRef<SignInStep>(step);

  useEffect(() => {
    if (previousStepReference.current === step) {
      return;
    }
    previousStepReference.current = step;
    const stepInputs = { email: emailInputReference, password: passwordInputReference, authenticatorCode: codeInputReference };
    stepInputs[step].current?.focus();
  }, [step]);

  useEffect(() => {
    const firstInvalidInput = fieldMessages.email ? emailInputReference : fieldMessages.password ? passwordInputReference : fieldMessages.code ? codeInputReference : null;
    firstInvalidInput?.current?.focus();
  }, [fieldMessages]);

  return (
    <form className={styles.form} onSubmit={signInFlow.submitCurrentStep} noValidate>
      <h1 className={styles.heading}>{stepHeadings[step]}</h1>
      {step === "email" ? (
        <p className={styles.subheading}>
          <Link href="/sign-up" className={styles.subheadingLink}>Or create an account</Link>
        </p>
      ) : (
        <div className={styles.identityChip}>
          <span className={styles.identityEmail}>{signInFlow.emailAddress.trim()}</span>
          <button type="button" className={styles.secondaryButton} onClick={signInFlow.changeEmailAddress}>Change</button>
        </div>
      )}
      {step === "authenticatorCode" ? (
        <p className={styles.subheading}>Open your authenticator app and enter the 6-digit code for Kobbi.</p>
      ) : null}
      <div className={styles.fields}>
        {step === "email" ? (
          <AuthenticationTextField
            identifier="email"
            label="Email address"
            placeholder="Enter your email"
            type="email"
            autoComplete="email"
            value={signInFlow.emailAddress}
            onValueChange={signInFlow.setEmailAddress}
            errorMessage={fieldMessages.email}
            inputReference={emailInputReference}
            canClear
          />
        ) : null}
        {step !== "email" ? (
          <input type="email" name="username" autoComplete="username" value={signInFlow.emailAddress.trim()} readOnly hidden />
        ) : null}
        {step === "password" ? (
          <AuthenticationTextField
            identifier="password"
            label="Password"
            placeholder="Enter your password"
            type="password"
            autoComplete="current-password"
            value={signInFlow.password}
            onValueChange={signInFlow.setPassword}
            errorMessage={fieldMessages.password}
            inputReference={passwordInputReference}
          />
        ) : null}
        {step === "authenticatorCode" ? (
          <AuthenticationTextField
            identifier="code"
            label="Authentication code"
            placeholder="000000"
            autoComplete="one-time-code"
            value={signInFlow.authenticatorCode}
            onValueChange={(code) => signInFlow.setAuthenticatorCode(code.replace(/\D/g, ""))}
            errorMessage={fieldMessages.code}
            inputReference={codeInputReference}
            isAuthenticatorCode
          />
        ) : null}
      </div>
      {step !== "email" && catalogDataSource === "api" ? (
        <TurnstileChallenge action="login" resetCount={signInFlow.turnstileResetCount} onTokenChange={signInFlow.setTurnstileToken} />
      ) : null}
      {signInFlow.formMessage ? <p className={styles.formMessage} role="alert">{signInFlow.formMessage}</p> : null}
      <AuthenticationSubmitButton label={step === "email" ? "Continue" : "Sign in"} busyLabel="Signing you in" isBusy={signInFlow.isSubmitting} />
      {step === "password" ? (
        <div className={styles.inlineLinks}>
          <Link href="/forgot-password" className={styles.textLink}>Forgot password?</Link>
        </div>
      ) : null}
    </form>
  );
}
