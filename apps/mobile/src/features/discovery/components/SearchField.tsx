import { mockSearchHints } from '@kobbi/mock-catalog';
import { useEffect, useRef, useState } from 'react';
import { Animated, Pressable, StyleSheet, TextInput, View } from 'react-native';
import { CrossIcon } from '../../../components/ui/icons/ActionIcons';
import { SearchIcon } from '../../../components/ui/icons/NavigationIcons';
import { radii, softShadow } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const hintIntervalMilliseconds = 3000;

export function SearchField({ query, onChangeQuery, onSubmit }: { query: string; onChangeQuery: (query: string) => void; onSubmit?: () => void }) {
  const { colors } = useKobbiTheme();
  const [hintIndex, setHintIndex] = useState(0);
  const hintOpacity = useRef(new Animated.Value(1)).current;
  const isShowingHint = query === '';

  useEffect(() => {
    if (!isShowingHint) {
      return;
    }
    const timer = setInterval(() => {
      Animated.timing(hintOpacity, { toValue: 0, duration: 180, useNativeDriver: true }).start(() => {
        setHintIndex(currentIndex => (currentIndex + 1) % mockSearchHints.length);
        Animated.timing(hintOpacity, { toValue: 1, duration: 220, useNativeDriver: true }).start();
      });
    }, hintIntervalMilliseconds);
    return () => clearInterval(timer);
  }, [hintOpacity, isShowingHint]);

  return (
    <View style={[styles.field, softShadow(colors.shadow), { backgroundColor: colors.surface, borderColor: colors.border }]}>
      <SearchIcon color={colors.mutedText} size={20} />
      <View style={styles.inputArea}>
        {isShowingHint ? (
          <Animated.Text pointerEvents="none" numberOfLines={1} style={[styles.hint, { color: colors.subtleText, opacity: hintOpacity }]}>
            {mockSearchHints[hintIndex]}
          </Animated.Text>
        ) : null}
        <TextInput
          testID="search-input"
          accessibilityLabel="Search products and stores"
          value={query}
          onChangeText={onChangeQuery}
          onSubmitEditing={onSubmit}
          autoCapitalize="none"
          autoCorrect={false}
          returnKeyType="search"
          style={[styles.input, { color: colors.text }]}
        />
      </View>
      {query.length > 0 ? (
        <Pressable accessibilityRole="button" accessibilityLabel="Clear search" hitSlop={12} onPress={() => onChangeQuery('')} style={[styles.clear, { backgroundColor: colors.surfaceMuted }]}>
          <CrossIcon color={colors.text} size={12} />
        </Pressable>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  field: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 56, borderRadius: radii.pill, borderWidth: 1, paddingHorizontal: 18 },
  inputArea: { flex: 1, justifyContent: 'center' },
  hint: { position: 'absolute', fontSize: 16 },
  input: { fontSize: 16, paddingVertical: 14 },
  clear: { width: 26, height: 26, borderRadius: 13, alignItems: 'center', justifyContent: 'center' },
});
