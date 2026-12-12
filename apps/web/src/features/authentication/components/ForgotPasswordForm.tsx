"use client";

import Link from "next/link";
import { type FormEvent, useRef, useState } from "react";
import { requestPasswordResetLink } from "@/services/authenticationApi";
import { describeAuthenticationFailure } from "../api/describeAuthenticationFailure";
import { validateEmailAddress } from "../schemas/authenticationFormValidation";
import { AuthenticationSubmitButton } from "./AuthenticationSubmitButton";
import { AuthenticationTextField } from "./AuthenticationTextField";
import styles from "./AuthenticationForm.module.css";

export function ForgotPasswordForm() {
  const [emailAddress, setEmailAddress] = useState("");
  const [emailMessage, setEmailMessage] = useState<string | undefined>(undefined);
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [requestedEmailAddress, setRequestedEmailAddress] = useState<string | null>(null);
  const emailInputReference = useRef<HTMLInputElement>(null);

  async function submitResetRequest(submitEvent: FormEvent<HTMLFormElement>) {
    submitEvent.preventDefault();
    if (isSubmitting) {
      return;
    }
    const validationMessage = validateEmailAddress(emailAddress);
    setEmailMessage(validationMessage ?? undefined);
    setFormMessage(null);
    if (validationMessage) {
      emailInputReference.current?.focus();
      return;
    }
    setIsSubmitting(true);
    try {
      await requestPasswordResetLink({ email: emailAddress.trim() });
      setRequestedEmailAddress(emailAddress.trim());
    } catch (failure) {
      const authenticationFailure = describeAuthenticationFailure(failure);
      setEmailMessage(authenticationFailure.fieldMessages.email);
      setFormMessage(authenticationFailure.formMessage);
    } finally {
      setIsSubmitting(false);
    }
  }

  if (requestedEmailAddress) {
    return (
      <div className={styles.form}>
        <h1 className={styles.heading}>Check your email</h1>
        <p className={styles.successMessage} role="status">
          If an account exists for <strong>{requestedEmailAddress}</strong>, we’ve sent a link to reset your password. The link expires in 60 minutes.
        </p>
        <div className={styles.inlineLinks}>
          <Link href="/sign-in" className={styles.textLink}>Back to sign in</Link>
        </div>
      </div>
    );
  }

  return (
    <form className={styles.form} onSubmit={submitResetRequest} noValidate>
      <h1 className={styles.heading}>Reset your password</h1>
      <p className={styles.subheading}>Enter the email you use for Kobbi and we’ll send you a reset link.</p>
      <div className={styles.fields}>
        <AuthenticationTextField
          identifier="email"
          label="Email address"
          placeholder="Enter your email"
          type="email"
          autoComplete="email"
          value={emailAddress}
          onValueChange={setEmailAddress}
          errorMessage={emailMessage}
          inputReference={emailInputReference}
          canClear
        />
      </div>
      {formMessage ? <p className={styles.formMessage} role="alert">{formMessage}</p> : null}
      <AuthenticationSubmitButton label="Send reset link" busyLabel="Sending reset link" isBusy={isSubmitting} />
      <div className={styles.inlineLinks}>
        <Link href="/sign-in" className={styles.textLink}>Back to sign in</Link>
      </div>
    </form>
  );
}
