import { useEffect } from 'react';
import { FlatList, KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useWorkspaceApis, type WorkspaceActor } from '../../../app/providers/WorkspaceApiProvider';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { PillButton } from '../../../components/ui/PillButton';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { workspaceStyles } from '../../dashboard/components/DemoWorkspace';
import { ChatComposer } from '../components/ChatComposer';

export function ConversationScreen({ actor, conversationId, storeSlug }: {
  actor: WorkspaceActor;
  conversationId: string;
  storeSlug?: string;
}) {
  const { communicationApis, mode } = useWorkspaceApis();
  const api = communicationApis[actor];
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const query = useWorkspaceQuery(async () => {
    const conversations = await api.listConversations();
    const conversation = conversations.find(item => item.id === conversationId && (!storeSlug || item.storeSlug === storeSlug));
    if (!conversation) {
      throw { httpStatusCode: 404 };
    }
    return { conversation, messages: await api.listMessages(conversationId) };
  }, `${actor}:${conversationId}:${storeSlug ?? ''}`);
  const { retry } = query;
  useEffect(() => api.subscribe?.(event => {
    if (event.conversationId === conversationId) {
      retry();
    }
  }), [api, conversationId, retry]);
  const canReply = query.status === 'success' && query.data.conversation.canReply;

  return (
    <KeyboardAvoidingView style={[styles.screen, { backgroundColor: colors.background }]}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScreenHeader title="Conversation" />
      <View style={styles.banner}>
        <Text style={[workspaceStyles.heading, { color: colors.text }]}>{mode === 'demo' ? 'Demo data' : 'Connected API'}</Text>
        <Text style={[workspaceStyles.caption, { color: colors.mutedText }]}>{mode === 'demo' ? 'Fictional participants. Messages reset on restart.' : 'Sender identity and reply permissions come from the server.'}</Text>
        <PillButton label="Refresh messages" tone="outline" onPress={query.retry} />
      </View>
      {query.status === 'loading' ? <Text style={[styles.banner, { color: colors.mutedText }]}>Loading messages…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' ? (
        <FlatList data={query.data.messages} keyExtractor={message => message.id} contentContainerStyle={styles.messages}
          ListHeaderComponent={<Text style={[workspaceStyles.heading, { color: colors.text }]}>{query.data.conversation.title}</Text>}
          ListEmptyComponent={<EmptyState title="No messages yet" message={mode === 'demo' ? 'Start this demo conversation.' : 'Messages will appear here when participants send them.'} />}
          renderItem={({ item: message }) => (
            <View style={[workspaceStyles.card, { backgroundColor: colors.surface }]}>
              <Text style={[workspaceStyles.body, { color: colors.text }]}>{message.sender.displayName} · {message.sender.role}</Text>
              <Text style={[workspaceStyles.body, { color: colors.text }]}>{message.body}</Text>
              <Text style={[workspaceStyles.caption, { color: colors.mutedText }]}>
                {new Date(message.sentAt).toLocaleString('en-NG')} · {mode === 'demo' ? 'Sent to demo memory' : 'Accepted by server'}
              </Text>
            </View>
          )} />
      ) : null}
      <View style={{ paddingBottom: insets.bottom }}>
        <ChatComposer key={`${actor}:${conversationId}`} conversationId={conversationId} canReply={canReply}
          onSend={async request => { await api.sendMessage(request); query.retry(); }} />
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  banner: { paddingHorizontal: spacing.large, paddingVertical: spacing.small },
  messages: { padding: spacing.large, gap: spacing.medium },
});
