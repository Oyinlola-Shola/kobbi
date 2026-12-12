import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { EmptyState } from '../../../components/shared/EmptyState';
import { PillButton } from '../../../components/ui/PillButton';
import { PillTextField } from '../../../components/ui/PillTextField';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AuthenticationLayout } from '../components/AuthenticationLayout';
import { hasFormErrors, validateCreateAccountForm, type CreateAccountFormValues, type FormErrors } from '../validation/authenticationFormValidation';

const pendingTurnstileToken = '';
const emptyValues: CreateAccountFormValues = { name: '', email: '', password: '', passwordConfirmation: '' };

export function CreateAccountScreen() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { register } = useAuthenticationSession();
  const [values, setValues] = useState<CreateAccountFormValues>(emptyValues);
  const [errors, setErrors] = useState<FormErrors<keyof CreateAccountFormValues>>({});
  const [submissionError, setSubmissionError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isRegistered, setIsRegistered] = useState(false);

  const updateValue = (fieldName: keyof CreateAccountFormValues) => (text: string) => {
    setValues(currentValues => ({ ...currentValues, [fieldName]: text }));
    setErrors(currentErrors => ({ ...currentErrors, [fieldName]: undefined }));
  };

  const submit = async () => {
    const validationErrors = validateCreateAccountForm(values);
    setErrors(validationErrors);
    if (hasFormErrors(validationErrors)) {
      return;
    }
    setSubmissionError(null);
    setIsSubmitting(true);
    try {
      await register({ name: values.name.trim(), email: values.email.trim(), password: values.password, password_confirmation: values.passwordConfirmation, turnstileToken: pendingTurnstileToken });
      setIsRegistered(true);
    } catch {
      setSubmissionError('We could not create your account. Please try again.');
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isRegistered) {
    return (
      <View style={[styles.screen, { backgroundColor: colors.surface }]}>
        <ScreenHeader backgroundColor={colors.surface} />
        <EmptyState
          iconKind="done"
          title="Check your email"
          message={`We sent a verification link to ${values.email.trim()}. Verify your address, then sign in.`}
          actionLabel="Sign in"
          onPressAction={() => navigation.replace({ name: 'SignIn' })}
        />
      </View>
    );
  }

  return (
    <AuthenticationLayout title="Create your Kobbi account" switchPrompt="Already have an account? Sign in" onPressSwitchPrompt={() => navigation.replace({ name: 'SignIn' })}>
      <PillTextField label="Name" placeholder="Your full name" value={values.name} onChangeText={updateValue('name')} errorMessage={errors.name} autoComplete="name" textContentType="name" />
      <PillTextField
        label="Email"
        placeholder="Enter your email"
        value={values.email}
        onChangeText={updateValue('email')}
        errorMessage={errors.email}
        keyboardType="email-address"
        autoCapitalize="none"
        autoComplete="email"
        textContentType="emailAddress"
      />
      <PillTextField label="Password" placeholder="At least 12 characters" value={values.password} onChangeText={updateValue('password')} errorMessage={errors.password} secureTextEntry textContentType="newPassword" />
      <PillTextField
        label="Confirm password"
        placeholder="Repeat your password"
        value={values.passwordConfirmation}
        onChangeText={updateValue('passwordConfirmation')}
        errorMessage={errors.passwordConfirmation}
        secureTextEntry
        textContentType="newPassword"
      />
      {submissionError ? <Text style={[styles.submissionError, { color: colors.danger }]}>{submissionError}</Text> : null}
      <PillButton label="Create account" size="large" isLoading={isSubmitting} onPress={submit} testID="create-account-submit" />
    </AuthenticationLayout>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  submissionError: { fontSize: 14, fontWeight: '600', textAlign: 'center' },
});
