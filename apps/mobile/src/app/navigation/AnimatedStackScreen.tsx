import { useEffect, useRef, type ReactNode } from 'react';
import { Animated, StyleSheet, useWindowDimensions } from 'react-native';
import { springConfiguration } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';

type AnimatedStackScreenProperties = {
  children: ReactNode;
  isRoot: boolean;
  isTopScreen: boolean;
  isLeaving: boolean;
  onLeaveComplete: () => void;
};

export function AnimatedStackScreen({ children, isRoot, isTopScreen, isLeaving, onLeaveComplete }: AnimatedStackScreenProperties) {
  const { width } = useWindowDimensions();
  const { colors } = useKobbiTheme();
  const entranceProgress = useRef(new Animated.Value(isRoot ? 1 : 0)).current;

  useEffect(() => {
    if (isLeaving) {
      Animated.timing(entranceProgress, { toValue: 0, duration: 220, useNativeDriver: true }).start(() => onLeaveComplete());
      return;
    }
    Animated.spring(entranceProgress, { ...springConfiguration, toValue: 1 }).start();
  }, [entranceProgress, isLeaving, onLeaveComplete]);

  const translateX = entranceProgress.interpolate({ inputRange: [0, 1], outputRange: [width, 0] });
  const isInteractive = isTopScreen && !isLeaving;

  return (
    <Animated.View
      pointerEvents={isInteractive ? 'auto' : 'none'}
      importantForAccessibility={isInteractive ? 'auto' : 'no-hide-descendants'}
      accessibilityElementsHidden={!isInteractive}
      style={[styles.screen, { backgroundColor: colors.background, transform: [{ translateX }] }]}>
      {children}
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  screen: { ...StyleSheet.absoluteFill },
});
