import type { SearchSuggestion } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ChevronIcon } from '../../../components/ui/icons/ActionIcons';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function SearchSuggestionRow({ suggestion, onSelect }: { suggestion: SearchSuggestion; onSelect?: () => void }) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const isRoundThumbnail = suggestion.kind !== 'product';
  return (
    <PressableScale
      onPress={() => {
        onSelect?.();
        navigation.openHref(suggestion.href);
      }}
      accessibilityRole="link"
      accessibilityLabel={`${suggestion.label}, ${suggestion.secondaryLabel}`}
      pressedScale={0.98}
      style={[styles.row, { backgroundColor: colors.surface }]}>
      <View style={[styles.thumbnail, isRoundThumbnail && styles.roundThumbnail, { backgroundColor: colors.mediaWell }]}>
        {suggestion.imageUrl ? <Image source={{ uri: suggestion.imageUrl }} style={styles.image} resizeMode={suggestion.kind === 'store' ? 'cover' : 'contain'} accessibilityIgnoresInvertColors /> : null}
      </View>
      <View style={styles.copy}>
        <Text numberOfLines={1} style={[styles.label, { color: colors.text }]}>
          {suggestion.label}
        </Text>
        <Text numberOfLines={1} style={[styles.secondary, { color: colors.mutedText }]}>
          {suggestion.secondaryLabel}
        </Text>
      </View>
      <ChevronIcon direction="right" color={colors.subtleText} size={16} />
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 10, borderRadius: radii.medium },
  roundThumbnail: { borderRadius: 24 },
  thumbnail: { width: 48, height: 48, borderRadius: radii.small, overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
  image: { width: '100%', height: '100%' },
  copy: { flex: 1, gap: 2 },
  label: { fontSize: 15, fontWeight: '600' },
  secondary: { fontSize: 13 },
});
