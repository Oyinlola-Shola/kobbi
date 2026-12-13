import type { AdministrationPermission, AdministratorAccount } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { workspaceStyles as styles } from './DemoWorkspace';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';

export function AdministratorPermissionEditor({ account, allowlist, onSave }: {
  account: AdministratorAccount;
  allowlist: AdministrationPermission[];
  onSave: (permissions: AdministrationPermission[]) => Promise<void>;
}) {
  const { colors } = useKobbiTheme();
  const { mode } = useWorkspaceApis();
  const [permissions, setPermissions] = useState(account.permissions);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  async function save() {
    setSaving(true);
    setError('');
    try {
      await onSave(permissions);
    } catch {
      setError('Permission changes were not confirmed. Refresh before trying again.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <View style={[styles.card, { backgroundColor: colors.surface }]}>
      <Text style={[styles.heading, { color: colors.text }]}>{account.displayName}</Text>
      <Text style={[styles.caption, { color: colors.mutedText }]}>{account.email} · {account.role}</Text>
      {account.role === 'superadmin' ? (
        <Text style={[styles.body, { color: colors.mutedText }]}>Superadmin privileges cannot be edited through administrator grants.</Text>
      ) : (
        <>
          {allowlist.map(permission => (
            <PillButton key={permission} label={`${permissions.includes(permission) ? 'Granted' : 'Not granted'}: ${permission}`}
              tone={permissions.includes(permission) ? 'soft' : 'outline'} isDisabled={saving}
              onPress={() => setPermissions(current => current.includes(permission) ? current.filter(item => item !== permission) : [...current, permission])} />
          ))}
          <PillButton label={`Save ${mode === 'demo' ? 'demo ' : ''}permissions for ${account.displayName}`} onPress={save} isLoading={saving} />
          {error ? <Text accessibilityRole="alert" style={[styles.body, { color: colors.text }]}>{error}</Text> : null}
        </>
      )}
    </View>
  );
}
