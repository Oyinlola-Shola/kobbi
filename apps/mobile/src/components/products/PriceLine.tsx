import type { MinorCurrencyAmount } from '@kobbi/api-contracts';
import { StyleSheet, Text, View } from 'react-native';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../utils/formatMinorCurrencyAmount';

type PriceLineProperties = {
  price: MinorCurrencyAmount;
  compareAtPrice: MinorCurrencyAmount | null;
  discountLabel?: string | null;
  size?: 'small' | 'large';
  textColor?: string;
  mutedTextColor?: string;
};

export function PriceLine({ price, compareAtPrice, discountLabel, size = 'small', textColor, mutedTextColor }: PriceLineProperties) {
  const { colors } = useKobbiTheme();
  const isLarge = size === 'large';
  return (
    <View style={styles.row}>
      <Text style={[styles.price, isLarge && styles.largePrice, { color: textColor ?? colors.text }]}>{formatMinorCurrencyAmount(price)}</Text>
      {compareAtPrice ? (
        <Text accessibilityLabel={`Was ${formatMinorCurrencyAmount(compareAtPrice)}`} style={[styles.compareAt, isLarge && styles.largeCompareAt, { color: mutedTextColor ?? colors.mutedText }]}>
          {formatMinorCurrencyAmount(compareAtPrice)}
        </Text>
      ) : null}
      {discountLabel && isLarge ? (
        <View style={[styles.discount, { backgroundColor: colors.dangerSoft }]}>
          <Text style={[styles.discountText, { color: colors.danger }]}>{discountLabel}</Text>
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', columnGap: 8, rowGap: 4 },
  price: { fontSize: 15, fontWeight: '800', fontVariant: ['tabular-nums'], letterSpacing: -0.3 },
  largePrice: { fontSize: 26 },
  largeCompareAt: { fontSize: 16 },
  compareAt: { fontSize: 12, textDecorationLine: 'line-through', fontWeight: '500', fontVariant: ['tabular-nums'] },
  discount: { borderRadius: 999, paddingHorizontal: 10, paddingVertical: 4 },
  discountText: { fontSize: 13, fontWeight: '700' },
});
