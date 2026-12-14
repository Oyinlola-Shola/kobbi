import type { DashboardReadModel, DashboardSection } from '@kobbi/api-contracts';
import { Text, View } from 'react-native';
import { EmptyState } from '../../../components/shared/EmptyState';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { DashboardMenu } from './DashboardMenu';
import { workspaceStyles as styles } from './DemoWorkspace';

export function DashboardReadView({ dashboard, onSelectSection, onPreviewOrder }: {
  dashboard: DashboardReadModel;
  onSelectSection: (section: DashboardSection) => void;
  onPreviewOrder?: (orderId: string) => void;
}) {
  const { colors } = useKobbiTheme();
  return (
    <>
      <DashboardMenu capabilities={dashboard.capabilities} selectedSection={dashboard.section} onSelectSection={onSelectSection} />
      {dashboard.dataMode === 'demo' ? <Text style={[styles.caption, { color: colors.mutedText }]}>Preview: this dashboard shows sample data, not your live store or account.</Text> : null}
      <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>{dashboard.heading}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>{dashboard.description}</Text>
      {dashboard.role === 'store' && dashboard.section === 'catalog' ? (
        <View style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>Preparing a product listing</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>Product upload is not available here yet. Prepare clear photos, a product name and description, price, available quantity and delivery details for when listing is available.</Text>
        </View>
      ) : null}
      {dashboard.metrics.map(metric => (
        <View key={metric.label} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.body, { color: colors.mutedText }]}>{metric.label}</Text>
          <Text style={[styles.heading, { color: colors.text }]}>
            {metric.value.kind === 'money' ? formatMinorCurrencyAmount(metric.value.amount) : metric.value.count}
          </Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{metric.description}</Text>
        </View>
      ))}
      {dashboard.entries.length === 0 ? <EmptyState title="Nothing here yet" message={dashboard.dataMode === 'demo' ? 'No demo records in this view.' : 'No records in this view.'} /> : null}
      {dashboard.entries.map(entry => (
        <View key={entry.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{entry.reference} · {entry.statusLabel}</Text>
          <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>{entry.title}</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>{entry.subtitle}</Text>
          {entry.amount ? <Text style={[styles.body, { color: colors.text }]}>{formatMinorCurrencyAmount(entry.amount)}</Text> : null}
          <Text style={[styles.body, { color: colors.mutedText }]}>{entry.detail}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{new Date(entry.updatedAt).toLocaleString('en-NG')}</Text>
          {onPreviewOrder ? <PillButton label={`Preview order ${entry.reference}`} tone="outline" onPress={() => onPreviewOrder(entry.id)} /> : null}
        </View>
      ))}
    </>
  );
}
