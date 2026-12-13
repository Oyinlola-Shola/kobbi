import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useWorkspaceApis, type WorkspaceActor } from '../../../app/providers/WorkspaceApiProvider';
import { PillButton } from '../../../components/ui/PillButton';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function StoreMessageButton({ storeSlug }: { storeSlug: string }) {
  const { session } = useAuthenticationSession();
  const { communicationApis } = useWorkspaceApis();
  const navigation = useKobbiNavigation();
  const { colors } = useKobbiTheme();
  const [isStarting, setIsStarting] = useState(false);
  const [error, setError] = useState('');
  const actor: WorkspaceActor = session?.demoRole === 'store_owner' ? 'store' :
    session?.demoRole === 'admin' || session?.demoRole === 'superadmin' ? session.demoRole : 'buyer';

  async function startConversation() {
    if (!session) {
      navigation.navigate({ name: 'SignIn' });
      return;
    }
    setIsStarting(true);
    setError('');
    try {
      const conversation = await communicationApis[actor].startStoreConversation({ storeSlug });
      navigation.navigate({ name: 'Conversation', actor, conversationId: conversation.id, storeSlug });
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : 'The conversation could not start. Please try again.');
    } finally {
      setIsStarting(false);
    }
  }

  if (session?.managedStoreSlugs.includes(storeSlug)) {
    return null;
  }
  return (
    <View style={styles.actions}>
      <PillButton label={isStarting ? 'Opening conversation…' : session ? 'Message store' : 'Sign in to message store'}
        tone="soft" disabled={isStarting} onPress={() => void startConversation()} testID="message-store" />
      {error ? <Text accessibilityRole="alert" style={{ color: colors.critical }}>{error}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  actions: { paddingHorizontal: spacing.screenEdge, gap: spacing.small, alignItems: 'flex-start' },
});
