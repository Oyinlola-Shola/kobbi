import { useEffect, useState } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { EmptyState } from '../../../components/shared/EmptyState';
import { SkeletonBlock } from '../../../components/ui/SkeletonBlock';
import { useCatalogQuery } from '../../../hooks/useCatalogQuery';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { SearchField } from '../components/SearchField';
import { SearchSuggestionRow } from '../components/SearchSuggestionRow';
import { useDiscoveryPreferences } from '../api/DiscoveryPreferences';

const searchDelayMilliseconds = 250;

export function SearchScreen() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const [query, setQuery] = useState('');
  const [submittedQuery, setSubmittedQuery] = useState('');
  const { recordSearch } = useDiscoveryPreferences();
  const suggestionsQuery = useCatalogQuery(catalogApi => catalogApi.searchSuggestions(submittedQuery, null), `search:${submittedQuery}`);

  useEffect(() => {
    const timer = setTimeout(() => setSubmittedQuery(query.trim()), searchDelayMilliseconds);
    return () => clearTimeout(timer);
  }, [query]);

  return (
    <View style={[styles.screen, { paddingTop: insets.top + spacing.large }]} testID="search-screen">
      <View style={styles.header}>
        <Text accessibilityRole="header" style={[typography.display, { color: colors.text }]}>
          Search
        </Text>
        <SearchField query={query} onChangeQuery={setQuery} onSubmit={() => recordSearch(query)} />
      </View>
      {suggestionsQuery.status === 'error' ? <ErrorScreen errorKind={suggestionsQuery.errorKind} onRetry={suggestionsQuery.retry} showsHeader={false} /> : null}
      <ScrollView contentContainerStyle={styles.results} keyboardShouldPersistTaps="handled">
        {suggestionsQuery.status === 'loading'
          ? [0, 1, 2, 3].map(placeholderIndex => <SkeletonBlock key={placeholderIndex} width="100%" height={68} radius={radii.medium} />)
          : null}
        {suggestionsQuery.status === 'success' && suggestionsQuery.data.length > 0 ? (
          <>
            <Text style={[styles.groupTitle, { color: colors.mutedText }]}>{submittedQuery === '' ? 'Popular right now' : `Results for "${submittedQuery}"`}</Text>
            {suggestionsQuery.data.map(suggestion => (
              <SearchSuggestionRow key={`${suggestion.kind}-${suggestion.href}`} suggestion={suggestion} onSelect={() => recordSearch(query)} />
            ))}
          </>
        ) : null}
        {suggestionsQuery.status === 'success' && suggestionsQuery.data.length === 0 ? (
          <EmptyState iconKind="search" title="No matches" message={`We could not find products, stores, or categories for "${submittedQuery}". Try a shorter word.`} actionLabel="Clear search" onPressAction={() => setQuery('')} />
        ) : null}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  header: { paddingHorizontal: spacing.screenEdge, gap: spacing.large, paddingBottom: spacing.medium },
  results: { paddingHorizontal: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.small },
  groupTitle: { fontSize: 13, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 0.8, marginVertical: spacing.small },
});
