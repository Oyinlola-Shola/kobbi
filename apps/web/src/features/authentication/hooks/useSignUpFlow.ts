"use client";

import { type FormEvent, useState } from "react";
import { registerAccount } from "@/services/authenticationApi";
import { describeAuthenticationFailure } from "../api/describeAuthenticationFailure";
import {
  validateEmailAddress,
  validateFullName,
  validateNewPassword,
  validatePasswordConfirmation,
} from "../schemas/authenticationFormValidation";

export type SignUpDetails = {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
};

const emptySignUpDetails: SignUpDetails = { name: "", email: "", password: "", password_confirmation: "" };

function validateSignUpDetails(signUpDetails: SignUpDetails): Record<string, string> {
  const fieldMessages = {
    name: validateFullName(signUpDetails.name),
    email: validateEmailAddress(signUpDetails.email),
    password: validateNewPassword(signUpDetails.password),
    password_confirmation: validatePasswordConfirmation(signUpDetails.password, signUpDetails.password_confirmation),
  };
  return Object.fromEntries(Object.entries(fieldMessages).filter((fieldMessage): fieldMessage is [string, string] => fieldMessage[1] !== null));
}

export function useSignUpFlow() {
  const [signUpDetails, setSignUpDetails] = useState<SignUpDetails>(emptySignUpDetails);
  const [fieldMessages, setFieldMessages] = useState<Record<string, string>>({});
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [registeredEmailAddress, setRegisteredEmailAddress] = useState<string | null>(null);
  const [turnstileToken, setTurnstileToken] = useState("");
  const [turnstileResetCount, setTurnstileResetCount] = useState(0);

  function updateSignUpDetail(fieldName: keyof SignUpDetails, value: string) {
    setSignUpDetails((currentDetails) => ({ ...currentDetails, [fieldName]: value }));
  }

  async function submitRegistration(submitEvent: FormEvent<HTMLFormElement>) {
    submitEvent.preventDefault();
    if (isSubmitting) {
      return;
    }
    const validationMessages = validateSignUpDetails(signUpDetails);
    setFieldMessages(validationMessages);
    setFormMessage(null);
    if (Object.keys(validationMessages).length > 0) {
      return;
    }
    setIsSubmitting(true);
    try {
      const registeredUser = await registerAccount({
        ...signUpDetails,
        name: signUpDetails.name.trim(),
        email: signUpDetails.email.trim(),
        turnstileToken,
      });
      setRegisteredEmailAddress(registeredUser.email);
      setSignUpDetails(emptySignUpDetails);
    } catch (failure) {
      const authenticationFailure = describeAuthenticationFailure(failure);
      setFieldMessages(authenticationFailure.fieldMessages);
      setFormMessage(authenticationFailure.formMessage);
      setTurnstileResetCount((resetCount) => resetCount + 1);
    } finally {
      setIsSubmitting(false);
    }
  }

  return {
    signUpDetails,
    updateSignUpDetail,
    fieldMessages,
    formMessage,
    isSubmitting,
    registeredEmailAddress,
    setTurnstileToken,
    turnstileResetCount,
    submitRegistration,
  };
}
