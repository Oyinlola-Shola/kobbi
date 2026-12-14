import type { DashboardOrderItem } from '@kobbi/api-contracts';
import { Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { workspaceStyles as styles } from '../../dashboard/components/DemoWorkspace';

export function OrderProducts({ items }: { items: DashboardOrderItem[] }) {
  const navigation = useKobbiNavigation();
  const { colors } = useKobbiTheme();
  return <>
    {items.map(item => (
      <View key={item.productId} style={styles.actions}>
        <Text style={[styles.body, { color: colors.text }]}>{item.title} · Qty {item.quantity}</Text>
        <Text style={[styles.caption, { color: colors.mutedText }]}>{formatMinorCurrencyAmount(item.unitPrice)} each at purchase</Text>
        <PillButton label={`View product: ${item.title}`} tone="outline"
          onPress={() => navigation.navigate({ name: 'Product', storeSlug: item.storeSlug, productSlug: item.productSlug })} />
      </View>
    ))}
  </>;
}
