import { StyleSheet, Text, View } from 'react-native';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { formatCompactCount } from '../../utils/formatCompactCount';

type RatingTextProperties = { rating: number | null; reviewCount: number | null; textColor?: string; size?: number };

export function RatingText({ rating, reviewCount, textColor, size = 13 }: RatingTextProperties) {
  const { colors } = useKobbiTheme();
  if (rating === null) {
    return null;
  }
  const reviewLabel = reviewCount !== null ? ` (${formatCompactCount(reviewCount)})` : '';
  return (
    <View style={styles.row} accessible accessibilityLabel={`Rated ${rating.toFixed(1)} out of 5${reviewCount !== null ? ` from ${reviewCount} reviews` : ''}`}>
      <Text style={{ color: colors.rating, fontSize: size }}>★</Text>
      <Text style={[styles.text, { color: textColor ?? colors.mutedText, fontSize: size }]}>
        {rating.toFixed(1)}
        {reviewLabel}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: 3 },
  text: { fontWeight: '600' },
});
