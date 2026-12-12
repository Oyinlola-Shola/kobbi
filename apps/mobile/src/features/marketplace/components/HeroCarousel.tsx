import type { HeroSlide } from '@kobbi/api-contracts';
import { useEffect, useRef, useState } from 'react';
import { Image, Pressable, ScrollView, StyleSheet, Text, useWindowDimensions, View, type NativeScrollEvent, type NativeSyntheticEvent, type ScrollViewInstance } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PagingDots } from '../../../components/ui/PagingDots';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const autoplayIntervalMilliseconds = 5000;
const slideGap = spacing.medium;

export function HeroCarousel({ slides }: { slides: HeroSlide[] }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { width } = useWindowDimensions();
  const scrollViewReference = useRef<ScrollViewInstance>(null);
  const [activeSlideIndex, setActiveSlideIndex] = useState(0);
  const activeSlideIndexReference = useRef(0);
  activeSlideIndexReference.current = activeSlideIndex;
  const [isPaused, setIsPaused] = useState(false);
  const [isDragging, setIsDragging] = useState(false);
  const slideWidth = width - spacing.screenEdge * 2;
  const pageWidth = slideWidth + slideGap;

  useEffect(() => {
    if (isPaused || isDragging || slides.length < 2) {
      return;
    }
    const timer = setInterval(() => {
      const nextIndex = (activeSlideIndexReference.current + 1) % slides.length;
      setActiveSlideIndex(nextIndex);
      scrollViewReference.current?.scrollTo({ x: nextIndex * pageWidth, animated: true });
    }, autoplayIntervalMilliseconds);
    return () => clearInterval(timer);
  }, [isPaused, isDragging, pageWidth, slides.length]);

  const showSlide = (slideIndex: number) => {
    setActiveSlideIndex(slideIndex);
    scrollViewReference.current?.scrollTo({ x: slideIndex * pageWidth, animated: true });
  };

  const onMomentumScrollEnd = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    setIsDragging(false);
    setActiveSlideIndex(Math.round(event.nativeEvent.contentOffset.x / pageWidth));
  };

  return (
    <View style={styles.container}>
      <ScrollView
        ref={scrollViewReference}
        horizontal
        decelerationRate="fast"
        snapToInterval={pageWidth}
        showsHorizontalScrollIndicator={false}
        onScrollBeginDrag={() => setIsDragging(true)}
        onMomentumScrollEnd={onMomentumScrollEnd}
        contentContainerStyle={styles.track}
        accessibilityLabel="Featured campaigns">
        {slides.map(slide => (
          <View key={slide.id} style={[styles.slide, { width: slideWidth }]}>
            <Image source={{ uri: slide.imageUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" accessibilityIgnoresInvertColors />
            <View style={[StyleSheet.absoluteFill, styles.scrim]} />
            <View style={styles.copy}>
              <Text style={styles.headline}>{slide.headline}</Text>
              <Text numberOfLines={2} style={styles.supportingText}>
                {slide.supportingText}
              </Text>
              <PillButton
                label={slide.callToActionLabel}
                tone={slide.callToActionTone === 'brand' ? 'brand' : 'soft'}
                size="compact"
                onPress={() => navigation.openHref(slide.callToActionHref)}
                style={styles.callToAction}
              />
            </View>
          </View>
        ))}
      </ScrollView>
      <View style={styles.controls}>
        <PagingDots pageCount={slides.length} activePageIndex={activeSlideIndex} onSelectPage={showSlide} />
        <Pressable
          onPress={() => setIsPaused(currentValue => !currentValue)}
          accessibilityRole="button"
          accessibilityLabel={isPaused ? 'Play slideshow' : 'Pause slideshow'}
          hitSlop={10}
          style={[styles.pauseButton, { backgroundColor: colors.surfaceMuted }]}>
          {isPaused ? <View style={[styles.playTriangle, { borderLeftColor: colors.text }]} /> : <PauseBars color={colors.text} />}
        </Pressable>
      </View>
    </View>
  );
}

function PauseBars({ color }: { color: string }) {
  return (
    <View style={styles.pauseBars}>
      <View style={[styles.pauseBar, { backgroundColor: color }]} />
      <View style={[styles.pauseBar, { backgroundColor: color }]} />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { gap: spacing.medium },
  track: { paddingHorizontal: spacing.screenEdge, gap: slideGap },
  slide: { height: 380, borderRadius: radii.large, overflow: 'hidden', justifyContent: 'flex-end' },
  scrim: { backgroundColor: 'rgba(0, 0, 0, 0.34)' },
  copy: { padding: spacing.extraLarge, gap: spacing.small },
  headline: { color: '#ffffff', fontSize: 32, fontWeight: '800', letterSpacing: -1, lineHeight: 36 },
  supportingText: { color: 'rgba(255, 255, 255, 0.9)', fontSize: 15, lineHeight: 21 },
  callToAction: { alignSelf: 'flex-start', marginTop: spacing.small },
  controls: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: spacing.medium },
  pauseButton: { width: 30, height: 30, borderRadius: 15, alignItems: 'center', justifyContent: 'center' },
  pauseBars: { flexDirection: 'row', gap: 3 },
  pauseBar: { width: 3, height: 10, borderRadius: 2 },
  playTriangle: { width: 0, height: 0, marginLeft: 2, borderTopWidth: 6, borderBottomWidth: 6, borderLeftWidth: 9, borderTopColor: 'transparent', borderBottomColor: 'transparent' },
});
