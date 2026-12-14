import type { StoreProfile } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { RatingText } from '../../../components/ui/RatingText';
import { spacing } from '../../../styles/designTokens';
import type { StoreThemeStyle } from '../api/storeThemeStyle';
import { StoreFollowButton } from './StoreFollowButton';

export type StoreBannerLayoutProperties = { store: StoreProfile; themeStyle: StoreThemeStyle };

export function CenteredStoreBanner({ store, themeStyle }: StoreBannerLayoutProperties) {
  return (
    <View testID="store-banner-centered" style={[styles.centeredFrame, { borderRadius: themeStyle.template.radii.card + 8 }]}>
      <Image source={{ uri: store.bannerImageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors />
      <View style={[StyleSheet.absoluteFill, styles.softScrim]} />
      <Text accessibilityRole="header" style={[styles.centeredName, themeStyle.headingTextStyle]}>
        {store.name}
      </Text>
      <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor="#ffffff" />
      <StoreFollowButton storeSlug={store.slug} storeName={store.name} themeStyle={themeStyle} variant="glass" />
    </View>
  );
}

export function FullBleedStoreBanner({ store, themeStyle }: StoreBannerLayoutProperties) {
  return (
    <View testID="store-banner-fullBleed" style={styles.fullBleed}>
      <Image source={{ uri: store.bannerImageUrl }} style={StyleSheet.absoluteFill} accessibilityIgnoresInvertColors />
      <View style={[StyleSheet.absoluteFill, styles.heavyScrim]} />
      <View style={[styles.accentBar, { backgroundColor: themeStyle.accentColor }]} />
      <Text accessibilityRole="header" numberOfLines={2} adjustsFontSizeToFit style={[styles.boldName, themeStyle.headingTextStyle]}>
        {store.name}
      </Text>
      <View style={styles.row}>
        <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor="rgba(255, 255, 255, 0.8)" />
        <StoreFollowButton storeSlug={store.slug} storeName={store.name} themeStyle={themeStyle} />
      </View>
    </View>
  );
}

export function StackedStoreBanner({ store, themeStyle }: StoreBannerLayoutProperties) {
  return (
    <View testID="store-banner-stacked" style={styles.stacked}>
      <Image source={{ uri: store.bannerImageUrl }} style={[styles.stackedImage, { borderRadius: themeStyle.template.radii.card }]} accessibilityIgnoresInvertColors />
      <View style={[styles.sticker, { backgroundColor: themeStyle.accentColor }]}>
        <Text accessibilityRole="header" style={[styles.stickerName, themeStyle.headingTextStyle, { color: themeStyle.accentContrastColor }]}>
          {store.name}
        </Text>
      </View>
      <Text style={[styles.tagline, { color: themeStyle.mutedTextColor }]}>{store.tagline}</Text>
      <View style={styles.row}>
        <RatingText rating={store.rating} reviewCount={store.reviewCount} textColor={themeStyle.mutedTextColor} />
        <StoreFollowButton storeSlug={store.slug} storeName={store.name} themeStyle={themeStyle} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  centeredFrame: { marginHorizontal: spacing.medium, height: 260, overflow: 'hidden', alignItems: 'center', justifyContent: 'center', gap: spacing.small, padding: spacing.large },
  softScrim: { backgroundColor: 'rgba(0, 0, 0, 0.32)' },
  centeredName: { color: '#ffffff', fontSize: 34, textAlign: 'center' },
  fullBleed: { height: 320, justifyContent: 'flex-end', padding: spacing.screenEdge, gap: spacing.medium },
  heavyScrim: { backgroundColor: 'rgba(0, 0, 0, 0.55)' },
  accentBar: { width: 56, height: 6 },
  boldName: { color: '#ffffff', fontSize: 46, lineHeight: 48 },
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: spacing.medium },
  stacked: { paddingHorizontal: spacing.screenEdge, alignItems: 'center', gap: spacing.medium },
  stackedImage: { width: '100%', height: 200 },
  sticker: { marginTop: -42, paddingHorizontal: 22, paddingVertical: 12, borderRadius: 999, borderWidth: 4, borderColor: '#ffffff', transform: [{ rotate: '-3deg' }] },
  stickerName: { fontSize: 26, textAlign: 'center' },
  tagline: { fontSize: 14, textAlign: 'center' },
});
