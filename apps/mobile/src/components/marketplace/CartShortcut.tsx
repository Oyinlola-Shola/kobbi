import { StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { useCartItemCount } from '../../features/carts/hooks/useCartLines';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { IconButton } from '../ui/IconButton';
import { BagIcon } from '../ui/icons/NavigationIcons';

export function CartShortcut() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const count = useCartItemCount();
  return (
    <IconButton accessibilityLabel={count ? `Cart, ${count} ${count === 1 ? 'item' : 'items'}` : 'Cart'} onPress={() => navigation.switchTab('cart')}>
      <BagIcon color={colors.text} size={23} />
      {count > 0 ? <View style={[styles.badge, { backgroundColor: colors.strongAction }]}>
        <Text style={[styles.badgeText, { color: colors.strongActionContrast }]}>{count > 99 ? '99+' : count}</Text>
      </View> : null}
    </IconButton>
  );
}

const styles = StyleSheet.create({
  badge: { position: 'absolute', right: -9, top: -7, minWidth: 18, height: 18, borderRadius: 9, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 2 },
  badgeText: { fontSize: 10, fontWeight: '800' },
});
