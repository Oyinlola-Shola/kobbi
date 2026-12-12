import { useEffect, useRef, type ComponentType } from 'react';
import { Animated, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { IconProperties } from '../../components/ui/icons/iconProperties';
import { BagIcon, ExploreIcon, HomeIcon, PersonIcon, SearchIcon } from '../../components/ui/icons/NavigationIcons';
import { useCartItemCount } from '../../features/carts/hooks/useCartLines';
import { radii, softShadow, springConfiguration } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { tabLabels, tabNames, type TabName } from '../routes/routeDefinitions';
import { useKobbiNavigation, useNavigationState } from './NavigationContext';

const tabIcons: Record<TabName, ComponentType<IconProperties>> = {
  home: HomeIcon,
  explore: ExploreIcon,
  search: SearchIcon,
  cart: BagIcon,
  account: PersonIcon,
};

export function BottomTabBar() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const { activeTab } = useNavigationState();
  const cartItemCount = useCartItemCount();
  return (
    <View style={[styles.wrapper, { paddingBottom: Math.max(insets.bottom, 10), backgroundColor: colors.background }]}>
      <View accessibilityRole="tablist" style={[styles.bar, softShadow(colors.shadow, 'medium'), { backgroundColor: colors.surface, borderColor: colors.border }]}>
        {tabNames.map(tabName => (
          <TabBarButton key={tabName} tabName={tabName} isActive={tabName === activeTab} badgeCount={tabName === 'cart' ? cartItemCount : 0} />
        ))}
      </View>
    </View>
  );
}

function TabBarButton({ tabName, isActive, badgeCount }: { tabName: TabName; isActive: boolean; badgeCount: number }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const highlight = useRef(new Animated.Value(isActive ? 1 : 0)).current;
  const TabIcon = tabIcons[tabName];

  useEffect(() => {
    Animated.spring(highlight, { ...springConfiguration, toValue: isActive ? 1 : 0 }).start();
  }, [highlight, isActive]);

  const onPress = () => (isActive ? navigation.popToRoot(tabName) : navigation.switchTab(tabName));
  const scale = highlight.interpolate({ inputRange: [0, 1], outputRange: [0.6, 1] });
  const iconColor = isActive ? colors.brand : colors.mutedText;
  const badgeLabel = badgeCount > 0 ? `, ${badgeCount} items` : '';

  return (
    <Pressable
      onPress={onPress}
      style={styles.tab}
      accessibilityRole="tab"
      accessibilityLabel={`${tabLabels[tabName]}${badgeLabel}`}
      accessibilityState={{ selected: isActive }}
      testID={`tab-${tabName}`}>
      <Animated.View style={[styles.highlight, { backgroundColor: colors.brandSoft, opacity: highlight, transform: [{ scale }] }]} />
      <TabIcon color={iconColor} size={22} />
      <Text style={[styles.label, { color: iconColor }]}>{tabLabels[tabName]}</Text>
      {badgeCount > 0 ? (
        <View style={[styles.badge, { backgroundColor: colors.brand, borderColor: colors.surface }]}>
          <Text style={[styles.badgeText, { color: colors.brandContrast }]}>{badgeCount > 99 ? '99+' : badgeCount}</Text>
        </View>
      ) : null}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  wrapper: { paddingHorizontal: 14, paddingTop: 6 },
  bar: { flexDirection: 'row', borderRadius: radii.large, borderWidth: 1, paddingVertical: 8, paddingHorizontal: 6 },
  tab: { flex: 1, alignItems: 'center', justifyContent: 'center', minHeight: 52, gap: 3 },
  highlight: { position: 'absolute', top: 0, bottom: 0, left: 4, right: 4, borderRadius: radii.medium },
  label: { fontSize: 11, fontWeight: '700' },
  badge: { position: 'absolute', top: 2, right: '22%', minWidth: 20, height: 20, borderRadius: 10, borderWidth: 2, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 4 },
  badgeText: { fontSize: 10, fontWeight: '800' },
});
