import type { ReactNode } from 'react';
import { KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { KobbiBrandMark } from '../../../components/ui/KobbiBrandMark';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

type AuthenticationLayoutProperties = {
  title: string;
  switchPrompt: string;
  onPressSwitchPrompt: () => void;
  children: ReactNode;
};

export function AuthenticationLayout({ title, switchPrompt, onPressSwitchPrompt, children }: AuthenticationLayoutProperties) {
  const { colors } = useKobbiTheme();
  return (
    <View style={[styles.screen, { backgroundColor: colors.surface }]}>
      <ScreenHeader backgroundColor={colors.surface} />
      <KeyboardAvoidingView style={styles.screen} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <View style={styles.brand}>
            <KobbiBrandMark size={46} />
          </View>
          <Text accessibilityRole="header" style={[styles.title, { color: colors.text }]}>
            {title}
          </Text>
          <Text accessibilityRole="link" onPress={onPressSwitchPrompt} style={[styles.switchPrompt, { color: colors.mutedText }]}>
            {switchPrompt}
          </Text>
          <View style={styles.form}>{children}</View>
          <Text style={[styles.legal, { color: colors.mutedText }]}>
            By continuing, you agree to Kobbi's <Text style={styles.underlined}>Terms</Text> and <Text style={styles.underlined}>Privacy Policy</Text>.
          </Text>
        </ScrollView>
      </KeyboardAvoidingView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { paddingHorizontal: spacing.extraLarge, paddingTop: spacing.extraLarge, paddingBottom: spacing.huge * 2 },
  brand: { alignItems: 'center', marginBottom: spacing.extraLarge },
  title: { fontSize: 34, fontWeight: '800', letterSpacing: -1.2, textAlign: 'center' },
  switchPrompt: { fontSize: 18, textAlign: 'center', marginTop: spacing.small, marginBottom: spacing.huge },
  form: { gap: spacing.large },
  legal: { fontSize: 14, lineHeight: 20, textAlign: 'center', marginTop: spacing.extraLarge, paddingHorizontal: spacing.large },
  underlined: { textDecorationLine: 'underline' },
});
