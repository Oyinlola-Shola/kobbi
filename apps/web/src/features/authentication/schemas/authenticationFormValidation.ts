const emailAddressPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const minimumNewPasswordLength = 12;
const maximumPasswordByteLength = 72;

export function validateEmailAddress(emailAddress: string): string | null {
  if (emailAddress.trim() === "") {
    return "Enter your email address.";
  }
  return emailAddressPattern.test(emailAddress.trim()) ? null : "Enter a valid email address, like name@example.com.";
}

export function validateCurrentPassword(password: string): string | null {
  return password === "" ? "Enter your password." : null;
}

export function validateNewPassword(password: string): string | null {
  if (password.length < minimumNewPasswordLength) {
    return `Use at least ${minimumNewPasswordLength} characters.`;
  }
  return new TextEncoder().encode(password).length > maximumPasswordByteLength ? "This password is too long. Use a shorter one." : null;
}

export function validatePasswordConfirmation(password: string, passwordConfirmation: string): string | null {
  return password === passwordConfirmation ? null : "The passwords don’t match.";
}

export function validateFullName(fullName: string): string | null {
  return fullName.trim() === "" ? "Enter your name." : null;
}

export function validateAuthenticatorCode(authenticatorCode: string): string | null {
  return /^[0-9]{6}$/.test(authenticatorCode) ? null : "Enter the 6-digit code from your authenticator app.";
}
