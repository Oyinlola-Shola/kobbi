import { Pressable, StyleSheet, View } from 'react-native';
import { useKobbiTheme } from '../../styles/useKobbiTheme';

type PagingDotsProperties = { pageCount: number; activePageIndex: number; onSelectPage?: (pageIndex: number) => void; activeColor?: string; inactiveColor?: string };

export function PagingDots({ pageCount, activePageIndex, onSelectPage, activeColor, inactiveColor }: PagingDotsProperties) {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.row}>
      {Array.from({ length: pageCount }, (_, pageIndex) => {
        const isActive = pageIndex === activePageIndex;
        return (
          <Pressable
            key={pageIndex}
            hitSlop={10}
            disabled={!onSelectPage}
            onPress={() => onSelectPage?.(pageIndex)}
            accessibilityRole="button"
            accessibilityLabel={`Go to slide ${pageIndex + 1}`}
            accessibilityState={{ selected: isActive }}>
            <View style={[styles.dot, isActive && styles.activeDot, { backgroundColor: isActive ? activeColor ?? colors.brand : inactiveColor ?? colors.border }]} />
          </Pressable>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6 },
  dot: { width: 8, height: 8, borderRadius: 4 },
  activeDot: { width: 22 },
});
