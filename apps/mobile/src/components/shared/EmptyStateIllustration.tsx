import type { ReactNode } from 'react';
import { StyleSheet, View } from 'react-native';
import { radii, softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { CheckIcon, CrossIcon, HeartIcon } from '../ui/icons/ActionIcons';
import { BagIcon, ExploreIcon, HomeIcon, SearchIcon } from '../ui/icons/NavigationIcons';

export type EmptyStateIconKind = 'bag' | 'search' | 'store' | 'heart' | 'grid' | 'warning' | 'done';

export function EmptyStateIllustration({ iconKind }: { iconKind: EmptyStateIconKind }) {
  const { colors } = useKobbiTheme();
  const iconColor = iconKind === 'warning' ? colors.danger : colors.brand;
  const icons: Record<EmptyStateIconKind, ReactNode> = {
    bag: <BagIcon color={iconColor} size={34} />,
    search: <SearchIcon color={iconColor} size={34} />,
    store: <HomeIcon color={iconColor} size={34} />,
    heart: <HeartIcon color={iconColor} size={34} isFilled={false} cutoutColor={colors.surface} />,
    grid: <ExploreIcon color={iconColor} size={34} />,
    warning: <CrossIcon color={iconColor} size={30} />,
    done: <CheckIcon color={iconColor} size={34} />,
  };
  return (
    <View style={styles.stage} accessible={false}>
      <View style={[styles.halo, { backgroundColor: iconKind === 'warning' ? colors.dangerSoft : colors.brandSoft }]} />
      <View style={[styles.backCard, { backgroundColor: colors.pastelLavender, transform: [{ rotate: '-12deg' }, { translateX: -26 }] }]} />
      <View style={[styles.backCard, { backgroundColor: colors.pastelPeach, transform: [{ rotate: '10deg' }, { translateX: 26 }] }]} />
      <View style={[styles.frontCard, softShadow(colors.shadow, 'medium'), { backgroundColor: colors.surface }]}>
        {icons[iconKind]}
        <View style={[styles.line, { backgroundColor: colors.surfaceMuted }]} />
        <View style={[styles.shortLine, { backgroundColor: colors.surfaceMuted }]} />
      </View>
      <View style={[styles.sparkle, styles.topSparkle, { backgroundColor: colors.pastelButter }]} />
      <View style={[styles.sparkle, styles.bottomSparkle, { backgroundColor: colors.pastelSky }]} />
    </View>
  );
}

const styles = StyleSheet.create({
  stage: { width: 200, height: 160, alignItems: 'center', justifyContent: 'center' },
  halo: { position: 'absolute', width: 150, height: 150, borderRadius: 75 },
  backCard: { position: 'absolute', width: 78, height: 96, borderRadius: radii.medium },
  frontCard: { width: 92, height: 112, borderRadius: radii.card, alignItems: 'center', justifyContent: 'center', gap: 8 },
  line: { width: 48, height: 7, borderRadius: 4 },
  shortLine: { width: 30, height: 7, borderRadius: 4 },
  sparkle: { position: 'absolute', width: 16, height: 16, borderRadius: 8 },
  topSparkle: { top: 18, right: 34 },
  bottomSparkle: { bottom: 22, left: 30, width: 10, height: 10 },
});
