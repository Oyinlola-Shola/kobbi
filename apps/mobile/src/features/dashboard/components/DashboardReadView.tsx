import type { DashboardReadModel, DashboardSection } from '@kobbi/api-contracts';
import { Text, View } from 'react-native';
import { EmptyState } from '../../../components/shared/EmptyState';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { workspaceStyles as styles } from './DemoWorkspace';

export function DashboardReadView({ dashboard, onSelectSection }: {
  dashboard: DashboardReadModel;
  onSelectSection: (section: DashboardSection) => void;
}) {
  const { colors } = useKobbiTheme();
  return (
    <>
      <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>{dashboard.heading}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>{dashboard.description}</Text>
      <View style={styles.actions}>
        {dashboard.capabilities.map(capability => (
          <PillButton key={capability.section} label={capability.label}
            tone={dashboard.section === capability.section ? 'brand' : 'outline'}
            isDisabled={!capability.enabled} onPress={() => onSelectSection(capability.section)} />
        ))}
      </View>
      {dashboard.metrics.map(metric => (
        <View key={metric.label} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.body, { color: colors.mutedText }]}>{metric.label}</Text>
          <Text style={[styles.heading, { color: colors.text }]}>
            {metric.value.kind === 'money' ? formatMinorCurrencyAmount(metric.value.amount) : metric.value.count}
          </Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{metric.description}</Text>
        </View>
      ))}
      {dashboard.entries.length === 0 ? <EmptyState title="Nothing here yet" message="No demo records in this view." /> : null}
      {dashboard.entries.map(entry => (
        <View key={entry.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{entry.reference} · {entry.statusLabel}</Text>
          <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>{entry.title}</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>{entry.subtitle}</Text>
          {entry.amount ? <Text style={[styles.body, { color: colors.text }]}>{formatMinorCurrencyAmount(entry.amount)}</Text> : null}
          <Text style={[styles.body, { color: colors.mutedText }]}>{entry.detail}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{new Date(entry.updatedAt).toLocaleString('en-NG')}</Text>
        </View>
      ))}
    </>
  );
}
