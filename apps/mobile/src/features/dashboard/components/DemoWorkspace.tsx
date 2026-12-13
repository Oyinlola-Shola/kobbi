import type { ReactNode } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function DemoWorkspace({ title, children }: { title: string; children: ReactNode }) {
  const { colors } = useKobbiTheme();
  return (
    <View style={[styles.screen, { backgroundColor: colors.background }]}>
      <ScreenHeader title={title} />
      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <View style={[styles.banner, { backgroundColor: colors.brandSoft }]}>
          <Text style={[typography.sectionTitle, { color: colors.text }]}>Demo data</Text>
          <Text style={[typography.caption, { color: colors.mutedText }]}>
            Sample workspace only. No real authentication, server permissions or financial actions.
          </Text>
        </View>
        {children}
      </ScrollView>
    </View>
  );
}

export const workspaceStyles = StyleSheet.create({
  card: { padding: spacing.large, borderRadius: radii.card, gap: spacing.small },
  actions: { gap: spacing.small },
  heading: { fontSize: 20, fontWeight: '800' },
  body: { fontSize: 14, lineHeight: 21 },
  caption: { fontSize: 12, lineHeight: 18 },
});

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { padding: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.large },
  banner: { padding: spacing.large, borderRadius: radii.card, gap: spacing.small },
});
