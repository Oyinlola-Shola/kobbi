import { Pressable, StyleSheet, Text, View } from 'react-native';
import { spacing, typography } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { ChevronIcon } from './icons/ActionIcons';

type SectionHeaderProperties = { title: string; subtitle?: string; actionLabel?: string; onPressAction?: () => void };

export function SectionHeader({ title, subtitle, actionLabel, onPressAction }: SectionHeaderProperties) {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.row}>
      <View style={styles.titles}>
        <Text accessibilityRole="header" style={[typography.sectionTitle, { color: colors.text }]}>
          {title}
        </Text>
        {subtitle ? <Text style={[typography.caption, { color: colors.mutedText }]}>{subtitle}</Text> : null}
      </View>
      {actionLabel && onPressAction ? (
        <Pressable onPress={onPressAction} accessibilityRole="button" accessibilityLabel={actionLabel} hitSlop={12} style={[styles.action, { backgroundColor: colors.surfaceMuted }]}>
          <ChevronIcon direction="right" color={colors.text} size={16} />
        </Pressable>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: spacing.screenEdge, marginBottom: spacing.medium },
  titles: { flex: 1, gap: 2 },
  action: { width: 34, height: 34, borderRadius: 17, alignItems: 'center', justifyContent: 'center' },
});
