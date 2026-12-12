import { useRef, useState } from 'react';
import { ScrollView, StyleSheet, useWindowDimensions, View, type NativeScrollEvent, type NativeSyntheticEvent, type ScrollViewInstance } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { KobbiWordmark } from '../../../components/ui/KobbiWordmark';
import { PagingDots } from '../../../components/ui/PagingDots';
import { PillButton } from '../../../components/ui/PillButton';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { onboardingSlides } from '../components/onboardingSlides';
import { OnboardingSlideView } from '../components/OnboardingSlideView';

export function OnboardingScreen({ onFinish }: { onFinish: () => void }) {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const scrollViewReference = useRef<ScrollViewInstance>(null);
  const [activePageIndex, setActivePageIndex] = useState(0);
  const isLastPage = activePageIndex === onboardingSlides.length - 1;

  const showPage = (pageIndex: number) => {
    setActivePageIndex(pageIndex);
    scrollViewReference.current?.scrollTo({ x: pageIndex * width, animated: true });
  };

  const onMomentumScrollEnd = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    setActivePageIndex(Math.round(event.nativeEvent.contentOffset.x / width));
  };

  return (
    <View style={[styles.screen, { backgroundColor: colors.background, paddingTop: insets.top + spacing.small, paddingBottom: insets.bottom + spacing.large }]}>
      <View style={styles.topBar}>
        <KobbiWordmark size={26} />
        {isLastPage ? null : <PillButton label="Skip" tone="soft" size="compact" onPress={onFinish} accessibilityLabel="Skip introduction" />}
      </View>
      <ScrollView
        ref={scrollViewReference}
        testID="onboarding-pager"
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={onMomentumScrollEnd}
        style={styles.pager}>
        {onboardingSlides.map((slide, slideIndex) => (
          <OnboardingSlideView key={slide.key} slide={slide} width={width} isActive={slideIndex === activePageIndex} />
        ))}
      </ScrollView>
      <View style={styles.footer}>
        <PagingDots pageCount={onboardingSlides.length} activePageIndex={activePageIndex} onSelectPage={showPage} />
        <PillButton label={isLastPage ? 'Get started' : 'Next'} size="large" onPress={isLastPage ? onFinish : () => showPage(activePageIndex + 1)} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  topBar: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: spacing.screenEdge, minHeight: 44 },
  pager: { flex: 1 },
  footer: { paddingHorizontal: spacing.screenEdge, gap: spacing.extraLarge },
});
