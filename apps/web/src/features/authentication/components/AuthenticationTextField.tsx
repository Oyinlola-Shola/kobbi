"use client";

import type { HTMLInputAutoCompleteAttribute, Ref } from "react";
import { CloseIcon } from "@/components/ui/Icons";
import styles from "./AuthenticationForm.module.css";

type AuthenticationTextFieldProps = {
  identifier: string;
  label: string;
  value: string;
  onValueChange: (value: string) => void;
  type?: "email" | "password" | "text";
  autoComplete: HTMLInputAutoCompleteAttribute;
  placeholder?: string;
  errorMessage?: string;
  hint?: string;
  inputReference?: Ref<HTMLInputElement>;
  isAuthenticatorCode?: boolean;
  canClear?: boolean;
};

export function AuthenticationTextField({
  identifier,
  label,
  value,
  onValueChange,
  type = "text",
  autoComplete,
  placeholder,
  errorMessage,
  hint,
  inputReference,
  isAuthenticatorCode = false,
  canClear = false,
}: AuthenticationTextFieldProps) {
  const messageIdentifier = `${identifier}-message`;
  const hintIdentifier = `${identifier}-hint`;
  const describedBy = errorMessage ? messageIdentifier : hint ? hintIdentifier : undefined;
  return (
    <div className={styles.field}>
      <label htmlFor={identifier} className="visually-hidden">{label}</label>
      <div className={styles.inputWrapper}>
        <input
          ref={inputReference}
          id={identifier}
          name={identifier}
          type={type}
          value={value}
          onChange={(changeEvent) => onValueChange(changeEvent.target.value)}
          autoComplete={autoComplete}
          placeholder={placeholder ?? label}
          className={`${styles.input} ${isAuthenticatorCode ? styles.codeInput : ""}`}
          aria-invalid={errorMessage ? true : undefined}
          aria-describedby={describedBy}
          inputMode={isAuthenticatorCode ? "numeric" : type === "email" ? "email" : undefined}
          maxLength={isAuthenticatorCode ? 6 : undefined}
          spellCheck={false}
          autoCapitalize={type === "text" && !isAuthenticatorCode ? "words" : "none"}
        />
        {canClear && value !== "" ? (
          <button type="button" className={styles.clearButton} onClick={() => onValueChange("")} aria-label={`Clear ${label.toLowerCase()}`}>
            <CloseIcon size={14} strokeWidth="3" />
          </button>
        ) : null}
      </div>
      {errorMessage ? <p id={messageIdentifier} className={styles.fieldMessage}>{errorMessage}</p> : null}
      {hint && !errorMessage ? <p id={hintIdentifier} className={styles.fieldHint}>{hint}</p> : null}
    </div>
  );
}
