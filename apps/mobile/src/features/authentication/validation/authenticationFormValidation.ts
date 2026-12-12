export type FormErrors<FieldName extends string> = Partial<Record<FieldName, string>>;

export type SignInFormValues = { email: string; password: string };

export type CreateAccountFormValues = { name: string; email: string; password: string; passwordConfirmation: string };

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const minimumPasswordLength = 12;

function emailError(email: string): string | undefined {
  if (email.trim() === '') {
    return 'Enter your email address.';
  }
  return emailPattern.test(email.trim()) ? undefined : 'Enter a valid email address, like name@example.com.';
}

function withoutEmptyErrors<FieldName extends string>(errors: FormErrors<FieldName>): FormErrors<FieldName> {
  return Object.fromEntries(Object.entries(errors).filter(([, message]) => message !== undefined)) as FormErrors<FieldName>;
}

export function validateSignInForm(values: SignInFormValues): FormErrors<keyof SignInFormValues> {
  return withoutEmptyErrors({
    email: emailError(values.email),
    password: values.password === '' ? 'Enter your password.' : undefined,
  });
}

export function validateCreateAccountForm(values: CreateAccountFormValues): FormErrors<keyof CreateAccountFormValues> {
  return withoutEmptyErrors({
    name: values.name.trim() === '' ? 'Enter your name.' : undefined,
    email: emailError(values.email),
    password: values.password.length < minimumPasswordLength ? `Use at least ${minimumPasswordLength} characters.` : undefined,
    passwordConfirmation: values.passwordConfirmation !== values.password || values.passwordConfirmation === '' ? 'Passwords do not match.' : undefined,
  });
}

export function hasFormErrors<FieldName extends string>(errors: FormErrors<FieldName>): boolean {
  return Object.keys(errors).length > 0;
}
