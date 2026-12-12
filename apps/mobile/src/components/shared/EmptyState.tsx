import { useEffect, useRef } from 'react';
import { Animated, StyleSheet, Text } from 'react-native';
import { spacing, springConfiguration, typography } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { PillButton } from '../ui/PillButton';
import { EmptyStateIllustration, type EmptyStateIconKind } from './EmptyStateIllustration';

type EmptyStateProperties = {
  title: string;
  message: string;
  iconKind?: EmptyStateIconKind;
  actionLabel?: string;
  onPressAction?: () => void;
  secondaryActionLabel?: string;
  onPressSecondaryAction?: () => void;
};

export function EmptyState({ title, message, iconKind = 'bag', actionLabel, onPressAction, secondaryActionLabel, onPressSecondaryAction }: EmptyStateProperties) {
  const { colors } = useKobbiTheme();
  const entrance = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.spring(entrance, { ...springConfiguration, toValue: 1 }).start();
  }, [entrance]);

  const translateY = entrance.interpolate({ inputRange: [0, 1], outputRange: [24, 0] });

  return (
    <Animated.View style={[styles.container, { opacity: entrance, transform: [{ translateY }] }]}>
      <EmptyStateIllustration iconKind={iconKind} />
      <Text accessibilityRole="header" style={[typography.title, styles.centered, { color: colors.text }]}>
        {title}
      </Text>
      <Text style={[typography.body, styles.centered, { color: colors.mutedText }]}>{message}</Text>
      {actionLabel && onPressAction ? <PillButton label={actionLabel} onPress={onPressAction} style={styles.action} /> : null}
      {secondaryActionLabel && onPressSecondaryAction ? <PillButton label={secondaryActionLabel} tone="soft" onPress={onPressSecondaryAction} style={styles.action} /> : null}
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  container: { alignItems: 'center', paddingHorizontal: spacing.huge, paddingVertical: spacing.huge, gap: spacing.medium },
  centered: { textAlign: 'center' },
  action: { alignSelf: 'stretch', marginTop: spacing.small },
});
