import { readableTextColor, type StoreColorTheme } from '@kobbi/mock-catalog';
import { StyleSheet, Text, View } from 'react-native';
import { CheckIcon } from '../../../components/ui/icons/ActionIcons';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

type ColorThemeOptionProperties = { colorTheme: StoreColorTheme; isSelected: boolean; onSelect: () => void; width: number };

export function ColorThemeOption({ colorTheme, isSelected, onSelect, width }: ColorThemeOptionProperties) {
  const { colors } = useKobbiTheme();
  return (
    <PressableScale
      testID={`color-theme-option-${colorTheme.key}`}
      onPress={onSelect}
      accessibilityRole="radio"
      accessibilityLabel={`${colorTheme.name} colour theme`}
      accessibilityHint={colorTheme.mood}
      accessibilityState={{ selected: isSelected }}
      pressedScale={0.95}
      style={[styles.option, { width, backgroundColor: colors.surface, borderColor: isSelected ? colorTheme.accent : colors.border }]}>
      <View style={[styles.swatch, { backgroundColor: colorTheme.accent }]}>{isSelected ? <CheckIcon color={readableTextColor(colorTheme.accent)} size={18} /> : null}</View>
      <View style={styles.copy}>
        <Text numberOfLines={1} style={[styles.name, { color: colors.text }]}>
          {colorTheme.name}
        </Text>
        <Text numberOfLines={2} style={[styles.mood, { color: colors.mutedText }]}>
          {colorTheme.mood}
        </Text>
      </View>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  option: { flexDirection: 'row', alignItems: 'center', gap: spacing.small, borderRadius: radii.medium, borderWidth: 2, padding: spacing.small },
  swatch: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  copy: { flex: 1, gap: 2 },
  name: { fontSize: 14, fontWeight: '700' },
  mood: { fontSize: 11, lineHeight: 14 },
});
