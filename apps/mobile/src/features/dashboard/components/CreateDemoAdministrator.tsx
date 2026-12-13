import type { AdministrationPermission, CreateAdministratorRequest } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text, TextInput, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { workspaceStyles as styles } from './DemoWorkspace';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';

export function CreateDemoAdministrator({ allowlist, onCreate }: {
  allowlist: AdministrationPermission[];
  onCreate: (request: CreateAdministratorRequest) => Promise<void>;
}) {
  const { colors } = useKobbiTheme();
  const { mode } = useWorkspaceApis();
  const [displayName, setDisplayName] = useState('');
  const [email, setEmail] = useState('');
  const [permissions, setPermissions] = useState<AdministrationPermission[]>([]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  async function create() {
    setSaving(true);
    setError('');
    try {
      await onCreate({ displayName, email, permissions });
      setDisplayName('');
      setEmail('');
      setPermissions([]);
    } catch (failure: unknown) {
      setError(failure instanceof Error ? failure.message : 'The demo administrator was not created.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <View style={[styles.card, { backgroundColor: colors.surface }]}>
      <Text style={[styles.heading, { color: colors.text }]}>{mode === 'demo' ? 'Create demo administrator' : 'Create administrator'}</Text>
      <TextInput accessibilityLabel="Administrator name" placeholder="Display name" placeholderTextColor={colors.mutedText}
        value={displayName} onChangeText={setDisplayName} editable={!saving} maxLength={100} style={{ color: colors.text }} />
      <TextInput accessibilityLabel="Administrator email" placeholder="Email address" placeholderTextColor={colors.mutedText}
        value={email} onChangeText={setEmail} editable={!saving} keyboardType="email-address" autoCapitalize="none" style={{ color: colors.text }} />
      {allowlist.map(permission => (
        <PillButton key={permission} label={`${permissions.includes(permission) ? 'Selected' : 'Select'}: ${permission}`}
          tone={permissions.includes(permission) ? 'soft' : 'outline'} isDisabled={saving}
          onPress={() => setPermissions(current => current.includes(permission) ? current.filter(item => item !== permission) : [...current, permission])} />
      ))}
      <PillButton label={mode === 'demo' ? 'Create demo admin' : 'Create administrator'} onPress={create} isLoading={saving} isDisabled={!displayName.trim() || !email.trim() || saving} />
      {error ? <Text accessibilityRole="alert" style={[styles.body, { color: colors.text }]}>{error}</Text> : null}
    </View>
  );
}
