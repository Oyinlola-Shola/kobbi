import { useEffect, useRef, useState, type ComponentType } from 'react';
import { Animated, Keyboard, Platform, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { IconProperties } from '../../components/ui/icons/iconProperties';
import { ExploreIcon, HomeIcon, PersonIcon } from '../../components/ui/icons/NavigationIcons';
import { radii, softShadow, springConfiguration } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { tabLabels, visibleTabNames } from '../routes/routeDefinitions';
import { useKobbiNavigation, useNavigationState } from './NavigationContext';

type VisibleTabName = (typeof visibleTabNames)[number];

const tabIcons: Record<VisibleTabName, ComponentType<IconProperties>> = {
  home: HomeIcon,
  explore: ExploreIcon,
  account: PersonIcon,
};

export function BottomTabBar() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const { activeTab } = useNavigationState();
  const [isKeyboardVisible, setIsKeyboardVisible] = useState(() => Keyboard.isVisible());

  useEffect(() => {
    const showSubscription = Keyboard.addListener(Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow', () => setIsKeyboardVisible(true));
    const hideSubscription = Keyboard.addListener(Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide', () => setIsKeyboardVisible(false));
    return () => {
      showSubscription.remove();
      hideSubscription.remove();
    };
  }, []);

  if (isKeyboardVisible) {
    return null;
  }

  return (
    <View style={[styles.wrapper, { paddingBottom: Math.max(insets.bottom, 10), backgroundColor: colors.background }]}>
      <View testID="bottom-tab-bar" accessibilityRole="tablist" accessibilityLabel="Main navigation" style={[styles.bar, softShadow(colors.shadow), { backgroundColor: colors.surface, borderColor: colors.border }]}>
        {visibleTabNames.map(tabName => (
          <TabBarButton key={tabName} tabName={tabName} isActive={tabName === activeTab} />
        ))}
      </View>
    </View>
  );
}

function TabBarButton({ tabName, isActive }: { tabName: VisibleTabName; isActive: boolean }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const highlight = useRef(new Animated.Value(isActive ? 1 : 0)).current;
  const TabIcon = tabIcons[tabName];

  useEffect(() => {
    const animation = Animated.spring(highlight, { ...springConfiguration, toValue: isActive ? 1 : 0 });
    animation.start();
    return () => animation.stop();
  }, [highlight, isActive]);

  const onPress = () => (isActive ? navigation.popToRoot(tabName) : navigation.switchTab(tabName));
  const scale = highlight.interpolate({ inputRange: [0, 1], outputRange: [0.85, 1] });
  const iconColor = isActive ? colors.brandContrast : colors.mutedText;

  return (
    <Pressable
      onPress={onPress}
      style={({ pressed }) => [styles.tab, pressed && styles.pressed]}
      accessibilityRole="tab"
      accessibilityLabel={tabLabels[tabName]}
      accessibilityHint={isActive ? 'Return to the beginning of this tab' : `Open ${tabLabels[tabName]}`}
      accessibilityState={{ selected: isActive }}
      testID={`tab-${tabName}`}>
      <View style={styles.iconContainer} accessible={false}>
        <Animated.View style={[styles.highlight, { backgroundColor: colors.brand, opacity: highlight, transform: [{ scale }] }]} />
        <TabIcon color={iconColor} size={22} />
      </View>
      <Text style={[styles.label, { color: isActive ? colors.text : colors.mutedText }]}>{tabLabels[tabName]}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  wrapper: { paddingHorizontal: 10, paddingTop: 6 },
  bar: { flexDirection: 'row', borderRadius: radii.card, borderWidth: 1, paddingVertical: 6, paddingHorizontal: 4 },
  tab: { flex: 1, alignItems: 'center', justifyContent: 'center', minHeight: 64, paddingHorizontal: 2, gap: 4 },
  pressed: { opacity: 0.7 },
  iconContainer: { width: 48, height: 32, alignItems: 'center', justifyContent: 'center' },
  highlight: { position: 'absolute', top: 0, bottom: 0, left: 0, right: 0, borderRadius: radii.pill },
  label: { fontSize: 11, fontWeight: '700', textAlign: 'center', flexShrink: 1 },
});
