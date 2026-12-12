import type { ReactNode } from 'react';
import { StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { minimumTouchTarget, radii, softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { KobbiBrandMark } from './KobbiBrandMark';
import { PressableScale } from './PressableScale';

export type PillButtonTone = 'brand' | 'strong' | 'soft' | 'outline';

type PillButtonProperties = {
  label: string;
  onPress: () => void;
  tone?: PillButtonTone;
  isLoading?: boolean;
  isDisabled?: boolean;
  leadingIcon?: ReactNode;
  size?: 'regular' | 'large' | 'compact';
  accessibilityLabel?: string;
  style?: StyleProp<ViewStyle>;
  testID?: string;
};

const heights = { compact: 38, regular: minimumTouchTarget + 6, large: 58 };

export function PillButton({ label, onPress, tone = 'brand', isLoading = false, isDisabled = false, leadingIcon, size = 'regular', accessibilityLabel, style, testID }: PillButtonProperties) {
  const { colors } = useKobbiTheme();
  const toneStyles: Record<PillButtonTone, { background: string; text: string; border: string }> = {
    brand: { background: colors.brand, text: colors.brandContrast, border: colors.brand },
    strong: { background: colors.strongAction, text: colors.strongActionContrast, border: colors.strongAction },
    soft: { background: colors.surfaceMuted, text: colors.text, border: colors.surfaceMuted },
    outline: { background: 'transparent', text: colors.text, border: colors.border },
  };
  const toneStyle = toneStyles[tone];
  const glow = tone === 'brand' ? softShadow(colors.brand, 'medium') : null;

  return (
    <PressableScale
      testID={testID}
      onPress={isLoading ? undefined : onPress}
      isDisabled={isDisabled}
      accessibilityLabel={accessibilityLabel ?? label}
      accessibilityState={{ busy: isLoading }}
      style={[
        styles.button,
        glow,
        isDisabled && styles.disabled,
        { minHeight: heights[size], backgroundColor: toneStyle.background, borderColor: toneStyle.border },
        style,
      ]}>
      {isLoading ? (
        <KobbiBrandMark size={22} color={toneStyle.text} isSpinning />
      ) : (
        <View style={styles.content}>
          {leadingIcon}
          <Text style={[styles.label, size === 'compact' && styles.compactLabel, { color: toneStyle.text }]}>{label}</Text>
        </View>
      )}
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  button: { borderRadius: radii.pill, borderWidth: 1.5, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 22 },
  disabled: { opacity: 0.5 },
  content: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  label: { fontSize: 16, fontWeight: '700', letterSpacing: -0.2 },
  compactLabel: { fontSize: 14 },
});
