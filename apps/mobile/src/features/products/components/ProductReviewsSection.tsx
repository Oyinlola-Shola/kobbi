import type { ProductDetail } from '@kobbi/api-contracts';
import { StyleSheet, Text, View } from 'react-native';
import { EmptyState } from '../../../components/shared/EmptyState';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatCompactCount } from '../../../utils/formatCompactCount';

export function ProductReviewsSection({ product }: { product: ProductDetail }) {
  const { colors } = useKobbiTheme();
  if (product.reviews.length === 0 || product.rating === null) {
    return <EmptyState iconKind="heart" title="No reviews yet" message="Be the first to review this product after your order arrives." />;
  }
  return (
    <View style={styles.container}>
      <View style={styles.summary}>
        <View style={styles.score}>
          <Text style={[styles.scoreValue, { color: colors.text }]}>{product.rating.toFixed(1)}</Text>
          <Text style={{ color: colors.rating }}>{'★'.repeat(Math.round(product.rating))}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{formatCompactCount(product.reviewCount ?? product.reviews.length)} reviews</Text>
        </View>
        <View style={styles.bars}>
          {product.ratingDistribution.map(({ stars, share }) => (
            <View key={stars} style={styles.barRow} accessible accessibilityLabel={`${stars} stars, ${Math.round(share * 100)} percent`}>
              <Text style={[styles.barLabel, { color: colors.mutedText }]}>{stars}</Text>
              <View style={[styles.barTrack, { backgroundColor: colors.surfaceMuted }]}>
                <View style={[styles.barFill, { width: `${Math.round(share * 100)}%`, backgroundColor: colors.rating }]} />
              </View>
            </View>
          ))}
        </View>
      </View>
      {product.reviews.map(review => (
        <View key={`${review.reviewerName}-${review.reviewedOn}`} style={[styles.review, { backgroundColor: colors.surfaceMuted }]}>
          <View style={styles.reviewHeader}>
            <Text style={[styles.reviewer, { color: colors.text }]}>{review.reviewerName}</Text>
            <Text style={{ color: colors.rating }} accessibilityLabel={`${review.rating} out of 5 stars`}>
              {'★'.repeat(review.rating)}
            </Text>
          </View>
          {review.title ? <Text style={[styles.reviewTitle, { color: colors.text }]}>{review.title}</Text> : null}
          <Text style={[styles.reviewBody, { color: colors.mutedText }]}>{review.body}</Text>
          <Text style={[styles.caption, { color: colors.subtleText }]}>{review.reviewedOn}</Text>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.medium },
  summary: { flexDirection: 'row', gap: spacing.large, alignItems: 'center' },
  score: { alignItems: 'center', gap: 2, minWidth: 90 },
  scoreValue: { fontSize: 40, fontWeight: '800', letterSpacing: -1 },
  caption: { fontSize: 12, fontWeight: '500' },
  bars: { flex: 1, gap: 5 },
  barRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  barLabel: { width: 10, fontSize: 12, fontWeight: '600' },
  barTrack: { flex: 1, height: 8, borderRadius: 4, overflow: 'hidden' },
  barFill: { height: 8, borderRadius: 4 },
  review: { borderRadius: radii.medium, padding: spacing.large, gap: 6 },
  reviewHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  reviewer: { fontSize: 14, fontWeight: '700' },
  reviewTitle: { fontSize: 15, fontWeight: '700' },
  reviewBody: { fontSize: 14, lineHeight: 20 },
});
