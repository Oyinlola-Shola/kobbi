import { useEffect, useRef } from 'react';
import { Animated, type DimensionValue } from 'react-native';
import { radii } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';

type SkeletonBlockProperties = { width: DimensionValue; height: number; radius?: number };

export function SkeletonBlock({ width, height, radius = radii.medium }: SkeletonBlockProperties) {
  const { colors } = useKobbiTheme();
  const pulse = useRef(new Animated.Value(0.55)).current;

  useEffect(() => {
    const pulseLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, { toValue: 1, duration: 700, useNativeDriver: true }),
        Animated.timing(pulse, { toValue: 0.55, duration: 700, useNativeDriver: true }),
      ]),
    );
    pulseLoop.start();
    return () => pulseLoop.stop();
  }, [pulse]);

  return <Animated.View accessible={false} style={{ width, height, borderRadius: radius, backgroundColor: colors.surfaceMuted, opacity: pulse }} />;
}
