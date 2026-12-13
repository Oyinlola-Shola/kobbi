import type { DashboardReadRequest, DashboardSection } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { DashboardReadView } from '../components/DashboardReadView';
import { DemoWorkspace, workspaceStyles } from '../components/DemoWorkspace';

export function DashboardScreen({ initialRequest }: { initialRequest: DashboardReadRequest }) {
  const navigation = useKobbiNavigation();
  const { dashboardApi } = useWorkspaceApis();
  const { colors } = useKobbiTheme();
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
      {request.role === 'store' ? <Text style={[workspaceStyles.body, { color: colors.text }]}>Store scope: {request.storeSlug}</Text> : null}
      {query.status === 'loading' ? <Text accessibilityRole="progressbar" style={{ color: colors.mutedText }}>Loading workspace…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' ? <DashboardReadView dashboard={query.data} onSelectSection={selectSection} /> : null}
      {request.role === 'buyer' ? (
        <>
          <PillButton label="Your activity history" tone="soft" onPress={() => navigation.navigate({ name: 'Activity' })} />
          <PillButton label="Messages and support" tone="soft" onPress={() => navigation.navigate({ name: 'Conversations', actor: 'buyer' })} />
        </>
      ) : null}
      {request.role === 'store' && query.status === 'success' ? (
        <>
          <PillButton label="Store appearance editor" tone="soft" onPress={() => navigation.navigate({ name: 'StoreAppearance', storeSlug: request.storeSlug })} />
          <PillButton label="Store support inbox" tone="soft" onPress={() => navigation.navigate({ name: 'Conversations', actor: 'store', storeSlug: request.storeSlug })} />
        </>
      ) : null}
    </DemoWorkspace>
  );
}
