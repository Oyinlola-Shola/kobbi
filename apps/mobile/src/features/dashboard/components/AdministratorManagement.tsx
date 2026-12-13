import type { AdministratorRole } from '@kobbi/api-contracts';
import { Text, View } from 'react-native';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AdministratorPermissionEditor } from './AdministratorPermissionEditor';
import { CreateDemoAdministrator } from './CreateDemoAdministrator';
import { workspaceStyles as styles } from './DemoWorkspace';

export function AdministratorManagement({ role }: { role: AdministratorRole }) {
  const { administratorApis, mode } = useWorkspaceApis();
  const api = administratorApis[role];
  const { colors } = useKobbiTheme();
  const query = useWorkspaceQuery(async () => {
    const access = await api.getAccess();
    const administrators = access.canManageAdministrators ? await api.listAdministrators() : [access.actor];
    return { access, administrators, audit: await api.getAuditLog() };
  }, role);
  if (query.status === 'error') {
    return <ErrorScreen errorKind={query.errorKind} showsHeader={false} onRetry={query.retry} />;
  }
  if (query.status === 'loading') {
    return <Text style={{ color: colors.mutedText }}>Loading permissions…</Text>;
  }
  const { access, administrators, audit } = query.data;
  return (
    <>
      <Text style={[styles.heading, { color: colors.text }]}>Role and permission matrix</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>{mode === 'demo' ? 'Demo actor' : 'Current actor'}: {access.actor.displayName} · {access.actor.role}</Text>
      <Text style={[styles.body, { color: colors.mutedText }]}>Selected permissions: {access.actor.permissions.join(', ') || 'None'}</Text>
      {access.canManageAdministrators ? (
        <>
          {administrators.map(account => <AdministratorPermissionEditor key={account.id} account={account} allowlist={access.grantablePermissions}
            onSave={async permissions => { await api.updateAdministratorPermissions(account.id, permissions); query.retry(); }} />)}
          <CreateDemoAdministrator allowlist={access.grantablePermissions}
            onCreate={async request => { await api.createAdministrator(request); query.retry(); }} />
        </>
      ) : <Text style={[styles.body, { color: colors.text }]}>Ordinary admins cannot create administrators or grant privileges. Only a superadmin can manage allowlisted permissions.</Text>}
      <Text style={[styles.heading, { color: colors.text }]}>Management activity log</Text>
      {audit.length === 0 ? <Text style={[styles.body, { color: colors.mutedText }]}>No management events yet.</Text> : null}
      {audit.map(event => (
        <View key={event.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.body, { color: colors.text }]}>{event.actorName} · {event.action}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{event.subject} · {event.outcome} · {new Date(event.occurredAt).toLocaleString('en-NG')}</Text>
        </View>
      ))}
    </>
  );
}
