import { useState } from 'react';
import { StyleSheet, Text } from 'react-native';
import { PressableScale } from '../../../components/ui/PressableScale';
import type { StoreThemeStyle } from '../api/storeThemeStyle';

type StoreFollowButtonProperties = { storeName: string; themeStyle: StoreThemeStyle; variant?: 'filled' | 'underlined' | 'glass' };

export function StoreFollowButton({ storeName, themeStyle, variant = 'filled' }: StoreFollowButtonProperties) {
  const [isFollowing, setIsFollowing] = useState(false);
  const label = isFollowing ? 'Following' : 'Follow';
  const variantStyles = {
    filled: { container: { backgroundColor: isFollowing ? themeStyle.surfaceColor : themeStyle.accentColor, borderRadius: Math.min(themeStyle.template.radii.chip, 999) }, text: { color: isFollowing ? themeStyle.textColor : themeStyle.accentContrastColor } },
    glass: { container: { backgroundColor: 'rgba(255, 255, 255, 0.82)', borderRadius: 999 }, text: { color: '#111111' } },
    underlined: { container: { backgroundColor: 'transparent', borderRadius: 0, paddingHorizontal: 0 }, text: { color: themeStyle.textColor, textDecorationLine: 'underline' as const } },
  }[variant];
  return (
    <PressableScale
      onPress={() => setIsFollowing(currentValue => !currentValue)}
      accessibilityLabel={isFollowing ? `Unfollow ${storeName}` : `Follow ${storeName}`}
      accessibilityState={{ selected: isFollowing }}
      style={[styles.button, variantStyles.container]}>
      <Text style={[styles.label, variantStyles.text]}>{label}</Text>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  button: { minHeight: 40, paddingHorizontal: 20, alignItems: 'center', justifyContent: 'center' },
  label: { fontSize: 14, fontWeight: '700' },
});
