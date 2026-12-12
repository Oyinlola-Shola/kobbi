"use client";

import Link from "next/link";
import { useEffect, useRef } from "react";
import { type SignUpDetails, useSignUpFlow } from "../hooks/useSignUpFlow";
import { AuthenticationSubmitButton } from "./AuthenticationSubmitButton";
import { AuthenticationTextField } from "./AuthenticationTextField";
import { TurnstileChallenge } from "./TurnstileChallenge";
import styles from "./AuthenticationForm.module.css";

const signUpFieldOrder: (keyof SignUpDetails)[] = ["name", "email", "password", "password_confirmation"];

export function SignUpForm() {
  const signUpFlow = useSignUpFlow();
  const { signUpDetails, fieldMessages, registeredEmailAddress } = signUpFlow;
  const formReference = useRef<HTMLFormElement>(null);
  const confirmationHeadingReference = useRef<HTMLHeadingElement>(null);

  useEffect(() => {
    const firstInvalidField = signUpFieldOrder.find((fieldName) => fieldMessages[fieldName]);
    if (firstInvalidField) {
      formReference.current?.querySelector<HTMLInputElement>(`#${firstInvalidField}`)?.focus();
    }
  }, [fieldMessages]);

  useEffect(() => {
    if (registeredEmailAddress) {
      confirmationHeadingReference.current?.focus();
    }
  }, [registeredEmailAddress]);

  if (registeredEmailAddress) {
    return (
      <div className={styles.form}>
        <h1 className={styles.heading} ref={confirmationHeadingReference} tabIndex={-1}>Your account is ready</h1>
        <p className={styles.successMessage} role="status">
          We created an account for <strong>{registeredEmailAddress}</strong>. Sign in to start shopping.
        </p>
        <Link href="/sign-in" className={styles.submitButton}>Continue to sign in</Link>
      </div>
    );
  }

  return (
    <form ref={formReference} className={styles.form} onSubmit={signUpFlow.submitRegistration} noValidate>
      <h1 className={styles.heading}>Create your Kobbi account</h1>
      <p className={styles.subheading}>
        <Link href="/sign-in" className={styles.subheadingLink}>Already have an account? Sign in</Link>
      </p>
      <div className={styles.fields}>
        <AuthenticationTextField
          identifier="name"
          label="Full name"
          autoComplete="name"
          value={signUpDetails.name}
          onValueChange={(value) => signUpFlow.updateSignUpDetail("name", value)}
          errorMessage={fieldMessages.name}
        />
        <AuthenticationTextField
          identifier="email"
          label="Email address"
          type="email"
          autoComplete="email"
          value={signUpDetails.email}
          onValueChange={(value) => signUpFlow.updateSignUpDetail("email", value)}
          errorMessage={fieldMessages.email}
          canClear
        />
        <AuthenticationTextField
          identifier="password"
          label="Create a password"
          type="password"
          autoComplete="new-password"
          value={signUpDetails.password}
          onValueChange={(value) => signUpFlow.updateSignUpDetail("password", value)}
          errorMessage={fieldMessages.password}
          hint="At least 12 characters."
        />
        <AuthenticationTextField
          identifier="password_confirmation"
          label="Confirm password"
          type="password"
          autoComplete="new-password"
          value={signUpDetails.password_confirmation}
          onValueChange={(value) => signUpFlow.updateSignUpDetail("password_confirmation", value)}
          errorMessage={fieldMessages.password_confirmation}
        />
      </div>
      <TurnstileChallenge action="register" resetCount={signUpFlow.turnstileResetCount} onTokenChange={signUpFlow.setTurnstileToken} />
      {signUpFlow.formMessage ? <p className={styles.formMessage} role="alert">{signUpFlow.formMessage}</p> : null}
      <AuthenticationSubmitButton label="Create account" busyLabel="Creating your account" isBusy={signUpFlow.isSubmitting} />
    </form>
  );
}
