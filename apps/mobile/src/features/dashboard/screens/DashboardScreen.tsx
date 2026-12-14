import type { DashboardReadRequest, DashboardSection } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { DashboardReadView } from '../components/DashboardReadView';
import { DemoWorkspace, workspaceStyles } from '../components/DemoWorkspace';
import { timeOfDayGreeting } from '../components/greeting';
import { SellerCatalog } from '../../catalog';

export function DashboardScreen({ initialRequest }: { initialRequest: DashboardReadRequest }) {
  const navigation = useKobbiNavigation();
  const { dashboardApi, mode } = useWorkspaceApis();
  const { colors } = useKobbiTheme();
  const { session } = useAuthenticationSession();
  const [request, setRequest] = useState(initialRequest);
  const query = useWorkspaceQuery(() => dashboardApi.readDashboard(request), JSON.stringify(request));
  const title = request.role === 'buyer' ? 'Buyer dashboard' : request.role === 'store' ? 'Seller dashboard' : 'Administration';
  const selectSection = (section: DashboardSection) => {
    if (section === 'messages') {
      navigation.navigate(request.role === 'store'
        ? { name: 'Conversations', actor: 'store', storeSlug: request.storeSlug }
        : { name: 'Conversations', actor: request.role });
      return;
    }
    setRequest(current => ({ ...current, section } as DashboardReadRequest));
  };
  return (
    <DemoWorkspace title={title}>
      {request.role === 'store' && session ? <Text accessibilityRole="header" style={[workspaceStyles.heading, { color: colors.text }]}>{timeOfDayGreeting(session.displayName)}</Text> : null}
      {request.role === 'store' ? <Text style={[workspaceStyles.body, { color: colors.text }]}>Store scope: {request.storeSlug}</Text> : null}
      {query.status === 'loading' ? <Text accessibilityRole="progressbar" style={{ color: colors.mutedText }}>Loading workspace…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' ? <DashboardReadView dashboard={query.data} onSelectSection={selectSection}
        catalogContent={request.role === 'store' && request.section === 'catalog' &&
          query.data.role === 'store' && query.data.section === 'catalog' &&
          query.data.capabilities.some(capability => capability.section === 'catalog' && capability.enabled) &&
          (mode === 'http' || (query.data.dataMode === 'demo' && session?.demoRole === 'store_owner' && session.managedStoreSlugs.includes(request.storeSlug)))
          ? <SellerCatalog key={`${session?.email}:${request.storeSlug}`} storeSlug={request.storeSlug} mode={mode} /> : null}
        onPreviewOrder={request.role === 'store' && request.section === 'orders' && query.data.role === 'store' &&
          query.data.section === 'orders' && query.data.dataMode === 'demo' && mode === 'demo' &&
          session?.managedStoreSlugs.includes(request.storeSlug) &&
          query.data.capabilities.some(capability => capability.section === 'orders' && capability.enabled)
          ? orderId => navigation.navigate({ name: 'OrderPreview', role: 'store', storeSlug: request.storeSlug, orderId }) : undefined} /> : null}
      {request.role === 'buyer' && query.status === 'success' ? (
        <>
          {query.data.capabilities.some(capability => capability.section === 'activity' && capability.enabled) ? <PillButton label="Your activity history" tone="soft" onPress={() => navigation.navigate({ name: 'Activity' })} /> : null}
          {query.data.capabilities.some(capability => capability.section === 'messages' && capability.enabled) ? <PillButton label="Messages and support" tone="soft" onPress={() => navigation.navigate({ name: 'Conversations', actor: 'buyer' })} /> : null}
        </>
      ) : null}
      {request.role === 'store' && query.status === 'success' ? (
        <>
          {query.data.capabilities.some(capability => capability.section === 'appearance' && capability.enabled) ? <PillButton label="Store appearance editor" tone="soft" onPress={() => navigation.navigate({ name: 'StoreAppearance', storeSlug: request.storeSlug })} /> : null}
          {query.data.capabilities.some(capability => capability.section === 'messages' && capability.enabled) ? <PillButton label="Store support inbox" tone="soft" onPress={() => navigation.navigate({ name: 'Conversations', actor: 'store', storeSlug: request.storeSlug })} /> : null}
        </>
      ) : null}
    </DemoWorkspace>
  );
}
