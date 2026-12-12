import { StyleSheet, Text } from 'react-native';
import { radii } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { PressableScale } from './PressableScale';

type ToggleChipProperties = {
  label: string;
  isSelected: boolean;
  onPress: () => void;
  selectedColor?: string;
  selectedTextColor?: string;
  backgroundColor?: string;
  textColor?: string;
  borderRadius?: number;
};

export function ToggleChip({ label, isSelected, onPress, selectedColor, selectedTextColor, backgroundColor, textColor, borderRadius = radii.pill }: ToggleChipProperties) {
  const { colors } = useKobbiTheme();
  return (
    <PressableScale
      onPress={onPress}
      accessibilityLabel={label}
      accessibilityState={{ selected: isSelected }}
      style={[
        styles.chip,
        {
          borderRadius,
          backgroundColor: isSelected ? selectedColor ?? colors.strongAction : backgroundColor ?? colors.surface,
          borderColor: isSelected ? selectedColor ?? colors.strongAction : colors.border,
        },
      ]}>
      <Text style={[styles.label, { color: isSelected ? selectedTextColor ?? colors.strongActionContrast : textColor ?? colors.text }]}>{label}</Text>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  chip: { minHeight: 40, paddingHorizontal: 16, justifyContent: 'center', borderWidth: 1 },
  label: { fontSize: 14, fontWeight: '600' },
});
