import type { ReactNode } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { ChevronIcon } from '../../../components/ui/icons/ActionIcons';
import { PressableScale } from '../../../components/ui/PressableScale';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

type AccountMenuRowProperties = { title: string; description: string; icon: ReactNode; iconBackgroundColor: string; onPress: () => void };

export function AccountMenuRow({ title, description, icon, iconBackgroundColor, onPress }: AccountMenuRowProperties) {
  const { colors } = useKobbiTheme();
  return (
    <PressableScale onPress={onPress} accessibilityLabel={title} accessibilityHint={description} pressedScale={0.98} style={[styles.row, { backgroundColor: colors.surface }]}>
      <View style={[styles.icon, { backgroundColor: iconBackgroundColor }]}>{icon}</View>
      <View style={styles.copy}>
        <Text style={[styles.title, { color: colors.text }]}>{title}</Text>
        <Text style={[styles.description, { color: colors.mutedText }]}>{description}</Text>
      </View>
      <ChevronIcon direction="right" color={colors.subtleText} size={16} />
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.medium, padding: spacing.medium, borderRadius: radii.card },
  icon: { width: 48, height: 48, borderRadius: 24, alignItems: 'center', justifyContent: 'center' },
  copy: { flex: 1, gap: 2 },
  title: { fontSize: 16, fontWeight: '700' },
  description: { fontSize: 13 },
});
