import type { DashboardReadRequest } from '@kobbi/api-contracts';
import { Text, View } from 'react-native';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import type { KobbiRoute } from '../../../app/routes/routeDefinitions';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { DemoWorkspace, workspaceStyles as styles } from '../../dashboard/components/DemoWorkspace';
import { OrderProducts } from '../components';

type OrderPreviewRoute = Extract<KobbiRoute, { name: 'OrderPreview' }>;

export function OrderPreviewScreen({ route }: { route: OrderPreviewRoute }) {
  const { session } = useAuthenticationSession();
  const { mode } = useWorkspaceApis();
  const allowed = session && mode === 'demo' &&
    (route.role === 'buyer' || session.managedStoreSlugs.includes(route.storeSlug));
  return (
    <DemoWorkspace title="Order preview">
      {allowed ? <OrderPreviewContent route={route} /> : <Unavailable />}
    </DemoWorkspace>
  );
}

function Unavailable() {
  const { colors } = useKobbiTheme();
  return <Text style={[styles.body, { color: colors.mutedText }]}>This order preview is unavailable for this account or workspace.</Text>;
}

function OrderPreviewContent({ route }: { route: OrderPreviewRoute }) {
  const { dashboardApi } = useWorkspaceApis();
  const { colors } = useKobbiTheme();
  const request: DashboardReadRequest = route.role === 'buyer'
    ? { role: 'buyer', section: 'orders' }
    : { role: 'store', storeSlug: route.storeSlug, section: 'orders' };
  const query = useWorkspaceQuery(() => dashboardApi.readDashboard(request), JSON.stringify(request));
  if (query.status === 'loading') {
    return <Text accessibilityRole="progressbar" style={{ color: colors.mutedText }}>Loading order preview…</Text>;
  }
  if (query.status === 'error') {
    return <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} />;
  }
  const entry = query.data.dataMode === 'demo' && query.data.role === route.role && query.data.section === 'orders'
    ? query.data.entries.find(item => item.id === route.orderId) : undefined;
  if (!entry) return <Unavailable />;
  const updatedAt = new Date(entry.updatedAt);
  return (
    <View style={[styles.card, { backgroundColor: colors.surface }]}>
      <Text style={[styles.caption, { color: colors.mutedText }]}>Demo order · read only{route.role === 'store' ? ` · ${route.storeSlug}` : ''}</Text>
      <Text style={[styles.caption, { color: colors.mutedText }]}>{entry.reference} · {entry.statusLabel}</Text>
      <Text accessibilityRole="header" style={[styles.heading, { color: colors.text }]}>{entry.title}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>{entry.subtitle}</Text>
      <Text style={[styles.body, { color: colors.text }]}>{entry.amount ? formatMinorCurrencyAmount(entry.amount) : 'Amount unavailable'}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>{entry.detail}</Text>
      {entry.orderItems ? <OrderProducts items={entry.orderItems} /> : null}
      <Text style={[styles.caption, { color: colors.mutedText }]}>Updated {Number.isNaN(updatedAt.getTime()) ? entry.updatedAt : updatedAt.toLocaleString('en-NG')}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>Delivery address, payment details and receipt or review eligibility are not available in this preview.</Text>
    </View>
  );
}
