import { Pressable, StyleSheet, Text, View } from 'react-native';
import { CheckIcon } from '../../../components/ui/icons/ActionIcons';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

type SettingsOptionProperties = {
  label: string;
  description?: string;
  selected: boolean;
  onPress: () => void;
};

export function SettingsOption({ label, description, selected, onPress }: SettingsOptionProperties) {
  const { colors } = useKobbiTheme();
  return (
    <Pressable
      accessibilityRole="radio"
      accessibilityLabel={label}
      accessibilityHint={description}
      accessibilityState={{ checked: selected }}
      onPress={onPress}
      style={[styles.option, { backgroundColor: colors.surface, borderColor: selected ? colors.brand : colors.border }]}>
      <View style={styles.copy}>
        <Text style={[styles.label, { color: colors.text }]}>{label}</Text>
        {description ? <Text style={[styles.description, { color: colors.mutedText }]}>{description}</Text> : null}
      </View>
      {selected ? <CheckIcon color={colors.brand} size={22} /> : null}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  option: { minHeight: 60, borderWidth: 1, borderRadius: radii.medium, padding: spacing.large, flexDirection: 'row', alignItems: 'center', gap: spacing.medium },
  copy: { flex: 1, gap: spacing.extraSmall },
  label: { fontSize: 16, fontWeight: '700' },
  description: { fontSize: 13, lineHeight: 19 },
});
