import { KobbiApiRequestError } from "@/services/apiClient";

export type AuthenticationFailure = {
  formMessage: string | null;
  fieldMessages: Record<string, string>;
  requiresAuthenticatorCode: boolean;
};

type LaravelValidationBody = { message?: unknown; errors?: unknown };

const friendlyStatusMessages: Record<number, string> = {
  401: "Your session has ended. Please sign in again.",
  403: "This action isn’t allowed for your account.",
  419: "Your session expired while you were signing in. Please try again.",
  429: "Too many attempts. Please wait a minute and try again.",
  503: "Sign-in is temporarily unavailable. Please try again shortly.",
};

const friendlyApplicationErrorMessages: Record<string, { field: string; message: string }> = {
  EMAIL_ADDRESS_ALREADY_REGISTERED: { field: "email", message: "An account with this email already exists. Sign in instead." },
};

function readFirstFieldMessages(validationErrors: unknown): Record<string, string> {
  if (typeof validationErrors !== "object" || validationErrors === null) {
    return {};
  }
  return Object.fromEntries(
    Object.entries(validationErrors).flatMap(([fieldName, fieldMessages]) =>
      Array.isArray(fieldMessages) && typeof fieldMessages[0] === "string" ? [[fieldName, fieldMessages[0]]] : [],
    ),
  );
}

function describeValidationFailure(responseBody: unknown, authenticatorCodeWasSent: boolean): AuthenticationFailure {
  const fieldMessages = readFirstFieldMessages((responseBody as LaravelValidationBody | null)?.errors);
  if (fieldMessages.code && !authenticatorCodeWasSent) {
    return { formMessage: null, fieldMessages: {}, requiresAuthenticatorCode: true };
  }
  if (fieldMessages.code) {
    fieldMessages.code = "That code didn’t work. Check your authenticator app and try again.";
  }
  if (fieldMessages.email === "The provided credentials are incorrect.") {
    return { formMessage: null, fieldMessages: { password: "The email or password you entered is incorrect." }, requiresAuthenticatorCode: false };
  }
  const turnstileMessage = fieldMessages.turnstileToken ? "We couldn’t verify you’re human. Complete the check and try again." : null;
  delete fieldMessages.turnstileToken;
  const formMessage = turnstileMessage ?? (Object.keys(fieldMessages).length === 0 ? "Please check your details and try again." : null);
  return { formMessage, fieldMessages, requiresAuthenticatorCode: false };
}

export function describeAuthenticationFailure(failure: unknown, authenticatorCodeWasSent = false): AuthenticationFailure {
  if (!(failure instanceof KobbiApiRequestError)) {
    return { formMessage: "We couldn’t reach Kobbi. Check your connection and try again.", fieldMessages: {}, requiresAuthenticatorCode: false };
  }
  const applicationError = failure.apiErrorResponse?.error ? friendlyApplicationErrorMessages[failure.apiErrorResponse.error.code] : undefined;
  if (applicationError) {
    return { formMessage: null, fieldMessages: { [applicationError.field]: applicationError.message }, requiresAuthenticatorCode: false };
  }
  if (failure.httpStatusCode === 422) {
    return describeValidationFailure(failure.apiErrorResponse, authenticatorCodeWasSent);
  }
  const formMessage = friendlyStatusMessages[failure.httpStatusCode] ?? "Something went wrong on our side. Please try again.";
  return { formMessage, fieldMessages: {}, requiresAuthenticatorCode: false };
}
