import { StyleSheet, Text, TextInput, View, type KeyboardTypeOptions } from 'react-native';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function SellerDraftField({ label, value, onChange, error, multiline, keyboardType }: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  error?: string;
  multiline?: boolean;
  keyboardType?: KeyboardTypeOptions;
}) {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.field}>
      <Text style={[styles.label, { color: colors.text }]}>{label}</Text>
      <TextInput accessibilityLabel={label} accessibilityHint={error ?? undefined}
        value={value} onChangeText={onChange} multiline={multiline} keyboardType={keyboardType}
        autoCapitalize={keyboardType === 'url' ? 'none' : 'sentences'}
        autoCorrect={keyboardType !== 'url'}
        style={[styles.input, multiline && styles.multiline, { color: colors.text, borderColor: error ? colors.danger : colors.border, backgroundColor: colors.background }]} />
      {error ? <Text accessibilityLiveRegion="polite" style={{ color: colors.danger }}>{error}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  field: { gap: spacing.small },
  label: { fontSize: 15, fontWeight: '700' },
  input: { borderWidth: 1, borderRadius: radii.small, padding: spacing.medium, minHeight: 48, fontSize: 16 },
  multiline: { minHeight: 96, textAlignVertical: 'top' },
});
