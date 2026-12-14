import { useState } from 'react';
import { Platform, StyleSheet, Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { PillButton } from '../../../components/ui/PillButton';
import { PillTextField } from '../../../components/ui/PillTextField';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AuthenticationLayout } from '../components/AuthenticationLayout';
import { MockAuthenticationError } from '@kobbi/mock-catalog';
import type { KobbiRoute } from '../../../app/routes/routeDefinitions';
import type { AuthenticatedSession } from '../api/authenticationService';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { hasFormErrors, validateSignInForm, type FormErrors, type SignInFormValues } from '../validation/authenticationFormValidation';

const pendingTurnstileToken = '';
function mockDashboardRoute(session: AuthenticatedSession): KobbiRoute {
  if (session.demoRole === 'store_owner' && session.managedStoreSlugs[0]) {
    return { name: 'SellerDashboard', storeSlug: session.managedStoreSlugs[0] };
  }
  if (session.demoRole === 'admin' || session.demoRole === 'superadmin') {
    return { name: 'Administration', role: session.demoRole };
  }
  return { name: 'BuyerDashboard' };
}

export function SignInScreen() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { signIn } = useAuthenticationSession();
  const { mode } = useWorkspaceApis();
  const [values, setValues] = useState<SignInFormValues>({ email: '', password: '' });
  const [errors, setErrors] = useState<FormErrors<keyof SignInFormValues>>({});
  const [submissionError, setSubmissionError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const updateValue = (fieldName: keyof SignInFormValues) => (text: string) => {
    setValues(currentValues => ({ ...currentValues, [fieldName]: text }));
    setErrors(currentErrors => ({ ...currentErrors, [fieldName]: undefined }));
  };

  const submit = async () => {
    const validationErrors = validateSignInForm(values);
    setErrors(validationErrors);
    if (hasFormErrors(validationErrors)) {
      return;
    }
    setSubmissionError(null);
    setIsSubmitting(true);
    try {
      const signedInSession = await signIn({ email: values.email.trim(), password: values.password, turnstileToken: pendingTurnstileToken, deviceName: `Kobbi ${Platform.OS}` });
      if (mode === 'demo' && signedInSession.demoRole) {
        navigation.replace(mockDashboardRoute(signedInSession));
      } else {
        navigation.goBack();
      }
    } catch (error) {
      setIsSubmitting(false);
      setSubmissionError(error instanceof MockAuthenticationError ? error.message : 'We could not sign you in. Check your details and try again.');
    }
  };

  return (
    <AuthenticationLayout title="Sign in to Kobbi" switchPrompt="Or create an account" onPressSwitchPrompt={() => navigation.replace({ name: 'CreateAccount' })}>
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
      <PillTextField
        label="Password"
        placeholder="Enter your password"
        value={values.password}
        onChangeText={updateValue('password')}
        errorMessage={errors.password}
        secureTextEntry
        autoComplete="password"
        textContentType="password"
      />
      {submissionError ? <Text style={[styles.submissionError, { color: colors.danger }]}>{submissionError}</Text> : null}
      <PillButton label="Continue" size="large" isLoading={isSubmitting} onPress={submit} testID="sign-in-continue" />
    </AuthenticationLayout>
  );
}

const styles = StyleSheet.create({
  submissionError: { fontSize: 14, fontWeight: '600', textAlign: 'center' },
});
