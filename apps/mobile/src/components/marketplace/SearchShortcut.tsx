import { StyleSheet, Text } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { radii, softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { SearchIcon } from '../ui/icons/NavigationIcons';
import { PressableScale } from '../ui/PressableScale';

export function SearchShortcut() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  return (
    <PressableScale
      onPress={() => navigation.switchTab('search')}
      accessibilityLabel="Search products and stores"
      pressedScale={0.98}
      style={[styles.pill, softShadow(colors.shadow), { backgroundColor: colors.surface, borderColor: colors.border }]}>
      <SearchIcon color={colors.mutedText} size={20} />
      <Text style={[styles.placeholder, { color: colors.mutedText }]}>Search products and stores</Text>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  pill: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 50, borderRadius: radii.pill, borderWidth: 1, paddingHorizontal: 18 },
  placeholder: { fontSize: 15, fontWeight: '500' },
});
