import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useWorkspaceApis, type WorkspaceActor } from '../../../app/providers/WorkspaceApiProvider';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { DemoWorkspace, workspaceStyles as styles } from '../../dashboard/components/DemoWorkspace';

export function ConversationsScreen({ actor, storeSlug }: { actor: WorkspaceActor; storeSlug?: string }) {
  const { communicationApis, mode } = useWorkspaceApis();
  const api = communicationApis[actor];
  const navigation = useKobbiNavigation();
  const { colors } = useKobbiTheme();
  const [revision, setRevision] = useState(0);
  useEffect(() => api.subscribe?.(() => setRevision(value => value + 1)), [api]);
  const query = useWorkspaceQuery(async () => {
    const conversations = await api.listConversations();
    return storeSlug ? conversations.filter(conversation => conversation.storeSlug === storeSlug) : conversations;
  }, `${actor}:${storeSlug ?? ''}:${revision}`);
  return (
    <DemoWorkspace title="Messages and support">
      <Text style={[styles.body, { color: colors.mutedText }]}>{mode === 'demo'
        ? 'In-memory demo conversations. Messages reset when the app restarts. Real-time backend delivery is planned.'
        : 'Server conversations. Use refresh to load current messages. Live updates require authenticated transport.'}</Text>
      <PillButton label="Refresh conversations" tone="outline" onPress={query.retry} />
      {storeSlug ? <Text style={[styles.body, { color: colors.text }]}>Store scope: {storeSlug}</Text> : null}
      {query.status === 'loading' ? <Text style={{ color: colors.mutedText }}>Loading conversations…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' && query.data.length === 0 ? <EmptyState title="No conversations yet" message="No support threads for this workspace." /> : null}
      {query.status === 'success' ? query.data.map(conversation => (
        <View key={conversation.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.heading, { color: colors.text }]}>{conversation.title}</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>{conversation.kind === 'store_customer' ? 'User–store support' : conversation.storeSlug ? 'Store–admin support' : 'Buyer support'}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>
            {conversation.participants.map(participant => `${participant.displayName} (${participant.role})`).join(' · ')}
          </Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{new Date(conversation.lastMessageAt).toLocaleString('en-NG')}</Text>
          {!conversation.canReply ? <Text style={[styles.body, { color: colors.mutedText }]}>Read-only: reply permission is not granted.</Text> : null}
          <PillButton label={`Open ${conversation.title}`} tone="soft"
            onPress={() => navigation.navigate({ name: 'Conversation', actor, storeSlug, conversationId: conversation.id })} />
        </View>
      )) : null}
    </DemoWorkspace>
  );
}
