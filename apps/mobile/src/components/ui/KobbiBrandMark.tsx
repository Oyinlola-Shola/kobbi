import { useEffect, useRef } from 'react';
import { Animated, Easing, View } from 'react-native';
import { useKobbiTheme } from '../../styles/useKobbiTheme';

type KobbiBrandMarkProperties = { size?: number; color?: string; isSpinning?: boolean };

export function KobbiBrandMark({ size = 48, color, isSpinning = false }: KobbiBrandMarkProperties) {
  const { colors } = useKobbiTheme();
  const markColor = color ?? colors.brand;
  const rotation = useRef(new Animated.Value(0)).current;
  const ringWidth = size * 0.26;

  useEffect(() => {
    if (!isSpinning) {
      return;
    }
    const spin = Animated.loop(Animated.timing(rotation, { toValue: 1, duration: 900, easing: Easing.linear, useNativeDriver: true }));
    spin.start();
    return () => spin.stop();
  }, [isSpinning, rotation]);

  const rotate = rotation.interpolate({ inputRange: [0, 1], outputRange: ['0deg', '360deg'] });

  return (
    <Animated.View accessible={false} style={{ width: size, height: size, transform: [{ rotate }] }}>
      <View
        style={{
          width: size,
          height: size,
          borderRadius: size / 2,
          borderWidth: ringWidth,
          borderColor: markColor,
          borderTopColor: 'transparent',
          transform: [{ rotate: '-30deg' }],
        }}
      />
      <View style={{ position: 'absolute', top: 0, left: size * 0.12, width: ringWidth, height: ringWidth, borderRadius: ringWidth / 2, backgroundColor: markColor }} />
    </Animated.View>
  );
}
