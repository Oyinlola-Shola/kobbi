import { useEffect, useRef, type ComponentType } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { spacing, springConfiguration, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { EscrowShieldIllustration } from '../illustrations/EscrowShieldIllustration';
import { ParcelRouteIllustration } from '../illustrations/ParcelRouteIllustration';
import { StoreFrontsIllustration } from '../illustrations/StoreFrontsIllustration';
import type { OnboardingIllustrationKind, OnboardingSlide } from './onboardingSlides';

const illustrations: Record<OnboardingIllustrationKind, ComponentType> = {
  storeFronts: StoreFrontsIllustration,
  escrowShield: EscrowShieldIllustration,
  parcelRoute: ParcelRouteIllustration,
};

type OnboardingSlideViewProperties = { slide: OnboardingSlide; width: number; isActive: boolean };

export function OnboardingSlideView({ slide, width, isActive }: OnboardingSlideViewProperties) {
  const { colors } = useKobbiTheme();
  const entrance = useRef(new Animated.Value(isActive ? 1 : 0)).current;
  const Illustration = illustrations[slide.illustrationKind];

  useEffect(() => {
    if (isActive) {
      entrance.setValue(0);
      Animated.spring(entrance, { ...springConfiguration, toValue: 1 }).start();
    }
  }, [entrance, isActive]);

  const illustrationScale = entrance.interpolate({ inputRange: [0, 1], outputRange: [0.86, 1] });
  const textTranslateY = entrance.interpolate({ inputRange: [0, 1], outputRange: [28, 0] });

  return (
    <View style={[styles.slide, { width }]} accessibilityElementsHidden={!isActive} importantForAccessibility={isActive ? 'auto' : 'no-hide-descendants'}>
      <Animated.View style={[styles.illustration, { opacity: entrance, transform: [{ scale: illustrationScale }] }]}>
        <Illustration />
      </Animated.View>
      <Animated.View style={[styles.copy, { opacity: entrance, transform: [{ translateY: textTranslateY }] }]}>
        <Text style={[styles.eyebrow, { color: colors.brand, backgroundColor: colors.brandSoft }]}>{slide.eyebrow}</Text>
        <Text accessibilityRole="header" style={[typography.display, styles.centered, { color: colors.text }]}>
          {slide.title}
        </Text>
        <Text style={[typography.body, styles.message, { color: colors.mutedText }]}>{slide.message}</Text>
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  slide: { flex: 1, alignItems: 'center', justifyContent: 'center', paddingHorizontal: spacing.huge, gap: spacing.extraLarge },
  illustration: { alignItems: 'center', justifyContent: 'center' },
  copy: { alignItems: 'center', gap: spacing.medium },
  eyebrow: { fontSize: 13, fontWeight: '800', paddingHorizontal: 14, paddingVertical: 6, borderRadius: 999, overflow: 'hidden', letterSpacing: 0.4 },
  centered: { textAlign: 'center' },
  message: { textAlign: 'center', lineHeight: 22 },
});
