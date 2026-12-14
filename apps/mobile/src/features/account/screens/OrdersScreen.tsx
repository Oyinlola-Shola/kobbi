import { Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { DemoWorkspace, workspaceStyles as styles } from '../../dashboard/components/DemoWorkspace';

export function OrdersScreen() {
  const { session } = useAuthenticationSession();
  const { mode } = useWorkspaceApis();
  const navigation = useKobbiNavigation();
  const { colors } = useKobbiTheme();
  return (
    <DemoWorkspace title="Orders">
      {!session ? (
        <>
          <Text style={[styles.body, { color: colors.mutedText }]}>Sign in to see the order workspace.</Text>
          <PillButton label="Sign in" onPress={() => navigation.navigate({ name: 'SignIn' })} />
        </>
      ) : mode === 'demo' ? <DemoOrders /> : (
        <Text style={[styles.body, { color: colors.mutedText }]}>Order details are not available here yet.</Text>
      )}
    </DemoWorkspace>
  );
}

function DemoOrders() {
  const { dashboardApi } = useWorkspaceApis();
  const navigation = useKobbiNavigation();
  const { colors } = useKobbiTheme();
  const query = useWorkspaceQuery(() => dashboardApi.readDashboard({ role: 'buyer', section: 'orders' }), 'buyer:orders');
  if (query.status === 'loading') return <Text accessibilityRole="progressbar" style={{ color: colors.mutedText }}>Loading demo orders…</Text>;
  if (query.status === 'error') return <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} />;
  if (query.data.dataMode !== 'demo' || query.data.role !== 'buyer' || query.data.section !== 'orders') {
    return <Text style={{ color: colors.mutedText }}>Demo orders are unavailable.</Text>;
  }
  return (
    <>
      <Text style={[styles.body, { color: colors.mutedText }]}>Sample orders, not your purchase history.</Text>
      {query.data.entries.length === 0 ? <Text style={{ color: colors.mutedText }}>No demo orders are available.</Text> : null}
      {query.data.entries.map(entry => (
        <View key={entry.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{entry.reference} · {entry.statusLabel}</Text>
          <Text style={[styles.heading, { color: colors.text }]}>{entry.title}</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>{entry.subtitle}</Text>
          {entry.amount ? <Text style={[styles.body, { color: colors.text }]}>{formatMinorCurrencyAmount(entry.amount)}</Text> : null}
          <PillButton label={`View preview for ${entry.reference}`} tone="outline"
            onPress={() => navigation.navigate({ name: 'OrderPreview', role: 'buyer', orderId: entry.id })} />
        </View>
      ))}
    </>
  );
}
