import { useEffect, useRef, useState } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { CheckIcon } from '../../../components/ui/icons/ActionIcons';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, springConfiguration } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const confirmationDurationMilliseconds = 2200;

export function AddToCartButton({ onAddToCart, isDisabled }: { onAddToCart: () => void; isDisabled: boolean }) {
  const { colors } = useKobbiTheme();
  const [isConfirming, setIsConfirming] = useState(false);
  const confirmation = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.spring(confirmation, { ...springConfiguration, toValue: isConfirming ? 1 : 0 }).start();
    if (!isConfirming) {
      return;
    }
    const timer = setTimeout(() => setIsConfirming(false), confirmationDurationMilliseconds);
    return () => clearTimeout(timer);
  }, [confirmation, isConfirming]);

  const addToCart = () => {
    onAddToCart();
    setIsConfirming(true);
  };

  const scale = confirmation.interpolate({ inputRange: [0, 1], outputRange: [0.8, 1] });

  return (
    <View>
      <PillButton label={isDisabled ? 'Sold out' : 'Add to cart'} size="large" onPress={addToCart} isDisabled={isDisabled} testID="add-to-cart" />
      {isConfirming ? (
        <Animated.View
          pointerEvents="none"
          accessibilityLiveRegion="polite"
          style={[styles.confirmation, { backgroundColor: colors.brand, opacity: confirmation, transform: [{ scale }] }]}>
          <CheckIcon color={colors.brandContrast} size={20} />
          <Text style={[styles.confirmationText, { color: colors.brandContrast }]}>Added to cart</Text>
        </Animated.View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  confirmation: { ...StyleSheet.absoluteFill, borderRadius: radii.pill, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  confirmationText: { fontSize: 16, fontWeight: '700' },
});
