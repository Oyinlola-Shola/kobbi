import type { ReactNode } from 'react';
import { StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import { minimumTouchTarget, radii, softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { PressableScale } from './PressableScale';

type IconButtonProperties = {
  accessibilityLabel: string;
  onPress: () => void;
  children: ReactNode;
  isRaised?: boolean;
  backgroundColor?: string;
  style?: StyleProp<ViewStyle>;
};

export function IconButton({ accessibilityLabel, onPress, children, isRaised = false, backgroundColor, style }: IconButtonProperties) {
  const { colors } = useKobbiTheme();
  return (
    <PressableScale
      onPress={onPress}
      accessibilityLabel={accessibilityLabel}
      pressedScale={0.9}
      style={[styles.button, { backgroundColor: backgroundColor ?? colors.surface }, isRaised && softShadow(colors.shadow), style]}>
      <View>{children}</View>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  button: { width: minimumTouchTarget, height: minimumTouchTarget, borderRadius: radii.pill, alignItems: 'center', justifyContent: 'center' },
});
