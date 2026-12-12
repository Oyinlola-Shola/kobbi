import { useState } from 'react';
import { Image, ScrollView, StyleSheet, useWindowDimensions, View, type NativeScrollEvent, type NativeSyntheticEvent } from 'react-native';
import { PagingDots } from '../../../components/ui/PagingDots';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function ProductGallery({ imageUrls, productTitle }: { imageUrls: string[]; productTitle: string }) {
  const { colors } = useKobbiTheme();
  const { width } = useWindowDimensions();
  const [activeImageIndex, setActiveImageIndex] = useState(0);
  const imageWidth = width - spacing.screenEdge * 2;

  const onMomentumScrollEnd = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    setActiveImageIndex(Math.round(event.nativeEvent.contentOffset.x / imageWidth));
  };

  return (
    <View style={styles.container}>
      <View style={[styles.frame, { width: imageWidth, backgroundColor: colors.mediaWell }]}>
        <ScrollView horizontal pagingEnabled showsHorizontalScrollIndicator={false} onMomentumScrollEnd={onMomentumScrollEnd} accessibilityLabel={`${productTitle} photos`}>
          {imageUrls.map((imageUrl, imageIndex) => (
            <Image
              key={imageUrl}
              source={{ uri: imageUrl }}
              style={{ width: imageWidth, height: imageWidth }}
              resizeMode="contain"
              accessibilityLabel={`${productTitle}, photo ${imageIndex + 1} of ${imageUrls.length}`}
              accessibilityIgnoresInvertColors
            />
          ))}
        </ScrollView>
      </View>
      {imageUrls.length > 1 ? <PagingDots pageCount={imageUrls.length} activePageIndex={activeImageIndex} /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { alignItems: 'center', gap: spacing.medium },
  frame: { aspectRatio: 1, borderRadius: radii.large, overflow: 'hidden' },
});
