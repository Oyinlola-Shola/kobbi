import { Image, StyleSheet, Text, View } from 'react-native';
import { RatingText } from '../../../components/ui/RatingText';
import { spacing } from '../../../styles/designTokens';
import type { StoreBannerLayoutProperties } from './StoreBannerImageLayouts';
import { StoreFollowButton } from './StoreFollowButton';

export function SplitStoreBanner({ store, themeStyle }: StoreBannerLayoutProperties) {
  return (
    <View testID="store-banner-split" style={[styles.split, { borderColor: themeStyle.borderColor }]}>
      <View style={styles.splitCopy}>
        <Text style={[styles.eyebrow, { color: themeStyle.accentColor }]}>The store</Text>
        <Text accessibilityRole="header" style={[styles.splitName, themeStyle.headingTextStyle, { color: themeStyle.textColor }]}>
          {store.name}
        </Text>
        <Text style={[styles.tagline, { color: themeStyle.mutedTextColor }]}>{store.tagline}</Text>
        <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor={themeStyle.mutedTextColor} />
        <View style={styles.followRow}>
          <StoreFollowButton storeSlug={store.slug} storeName={store.name} themeStyle={themeStyle} />
        </View>
      </View>
      <Image source={{ uri: store.bannerImageUrl }} style={[styles.splitImage, { borderRadius: themeStyle.template.radii.image }]} accessibilityIgnoresInvertColors />
    </View>
  );
}

export function PlainStoreBanner({ store, themeStyle }: StoreBannerLayoutProperties) {
  return (
    <View testID="store-banner-plain" style={[styles.plain, { borderBottomColor: themeStyle.borderColor }]}>
      <Text accessibilityRole="header" style={[styles.plainName, themeStyle.headingTextStyle, { color: themeStyle.textColor }]}>
        {store.name}
      </Text>
      <Text style={[styles.tagline, styles.centered, { color: themeStyle.mutedTextColor }]}>{store.tagline}</Text>
      <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor={themeStyle.mutedTextColor} />
      <StoreFollowButton storeSlug={store.slug} storeName={store.name} themeStyle={themeStyle} variant="underlined" />
    </View>
  );
}

const styles = StyleSheet.create({
  split: { flexDirection: 'row', marginHorizontal: spacing.screenEdge, paddingVertical: spacing.large, gap: spacing.large, borderTopWidth: 1, borderBottomWidth: 1 },
  splitCopy: { flex: 1, gap: spacing.small, justifyContent: 'center' },
  eyebrow: { fontSize: 12, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 1.5 },
  splitName: { fontSize: 32, lineHeight: 36 },
  splitImage: { width: '42%', aspectRatio: 0.75 },
  followRow: { flexDirection: 'row', marginTop: spacing.small },
  plain: { alignItems: 'center', gap: spacing.small, paddingVertical: spacing.huge, marginHorizontal: spacing.screenEdge, borderBottomWidth: 1 },
  plainName: { fontSize: 22 },
  tagline: { fontSize: 14, lineHeight: 20 },
  centered: { textAlign: 'center' },
});
