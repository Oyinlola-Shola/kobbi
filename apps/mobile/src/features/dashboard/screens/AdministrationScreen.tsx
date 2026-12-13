import type { AdministratorRole, DashboardReadRequest } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AdministratorManagement } from '../components/AdministratorManagement';
import { DashboardReadView } from '../components/DashboardReadView';
import { DemoWorkspace, workspaceStyles as styles } from '../components/DemoWorkspace';

export function AdministrationScreen({ role }: { role: AdministratorRole }) {
  const navigation = useKobbiNavigation();
  const { administrationDashboardApis, mode } = useWorkspaceApis();
  const { colors } = useKobbiTheme();
  const [request, setRequest] = useState<DashboardReadRequest>({ role: 'admin', section: 'overview' });
  const api = administrationDashboardApis[role];
  const query = useWorkspaceQuery(() => api.readDashboard(request), `${role}:${JSON.stringify(request)}`);
  return (
    <DemoWorkspace title={mode === 'http' ? 'Administration' : role === 'superadmin' ? 'Superadmin workspace' : 'Admin workspace'}>
      {mode === 'demo' ? <>
        <Text style={[styles.body, { color: colors.text }]}>Demo-only role: {role}. Switching previews fictional access, not real privileges.</Text>
        <PillButton label={`Preview demo ${role === 'admin' ? 'superadmin' : 'admin'}`} tone="outline"
          onPress={() => navigation.replace({ name: 'Administration', role: role === 'admin' ? 'superadmin' : 'admin' })} />
      </> : null}
      {query.status === 'loading' ? <Text style={{ color: colors.mutedText }}>Loading operations…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' ? <DashboardReadView dashboard={query.data}
        onSelectSection={section => {
          if (section === 'messages') {
            navigation.navigate({ name: 'Conversations', actor: role });
          } else {
            setRequest({ role: 'admin', section } as DashboardReadRequest);
          }
        }} /> : null}
      <PillButton label="Administration support inbox" tone="soft" onPress={() => navigation.navigate({ name: 'Conversations', actor: role })} />
      <PillButton label="Administration activity" tone="soft" onPress={() => navigation.navigate({ name: 'Activity', actor: role })} />
      <AdministratorManagement key={role} role={role} />
    </DemoWorkspace>
  );
}
