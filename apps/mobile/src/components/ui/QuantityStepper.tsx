import { StyleSheet, Text, View } from 'react-native';
import { radii } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { CrossIcon, PlusIcon } from './icons/ActionIcons';
import { PressableScale } from './PressableScale';

type QuantityStepperProperties = {
  quantity: number;
  onChangeQuantity: (quantity: number) => void;
  itemLabel: string;
  minimumQuantity?: number;
  showsRemoveAtMinimum?: boolean;
  onRemove?: () => void;
};

export function QuantityStepper({ quantity, onChangeQuantity, itemLabel, minimumQuantity = 1, showsRemoveAtMinimum = false, onRemove }: QuantityStepperProperties) {
  const { colors } = useKobbiTheme();
  const isAtMinimum = quantity <= minimumQuantity;
  const showsRemove = showsRemoveAtMinimum && isAtMinimum && onRemove;
  return (
    <View style={[styles.stepper, { backgroundColor: colors.surfaceMuted }]}>
      <PressableScale
        accessibilityLabel={showsRemove ? `Remove ${itemLabel}` : `Decrease quantity of ${itemLabel}`}
        isDisabled={isAtMinimum && !showsRemove}
        onPress={() => (showsRemove ? onRemove() : onChangeQuantity(quantity - 1))}
        style={[styles.control, { backgroundColor: colors.surface }]}>
        {showsRemove ? <CrossIcon color={colors.danger} size={16} /> : <PlusIcon color={colors.text} size={16} showsVerticalBar={false} />}
      </PressableScale>
      <Text accessibilityLabel={`Quantity ${quantity}`} accessibilityLiveRegion="polite" style={[styles.quantity, { color: colors.text }]}>
        {quantity}
      </Text>
      <PressableScale accessibilityLabel={`Increase quantity of ${itemLabel}`} onPress={() => onChangeQuantity(quantity + 1)} style={[styles.control, { backgroundColor: colors.surface }]}>
        <PlusIcon color={colors.text} size={16} />
      </PressableScale>
    </View>
  );
}

const styles = StyleSheet.create({
  stepper: { flexDirection: 'row', alignItems: 'center', alignSelf: 'flex-start', borderRadius: radii.pill, padding: 4, gap: 4 },
  control: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  quantity: { minWidth: 32, textAlign: 'center', fontSize: 16, fontWeight: '700', fontVariant: ['tabular-nums'] },
});
