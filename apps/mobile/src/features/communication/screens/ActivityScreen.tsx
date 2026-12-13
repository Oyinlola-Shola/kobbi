import { Text, View } from 'react-native';
import { useWorkspaceApis, type WorkspaceActor } from '../../../app/providers/WorkspaceApiProvider';
import { EmptyState } from '../../../components/shared/EmptyState';
import { ErrorScreen } from '../../../components/shared/ErrorScreen';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { DemoWorkspace, workspaceStyles as styles } from '../../dashboard/components/DemoWorkspace';

export function ActivityScreen({ actor = 'buyer' }: { actor?: WorkspaceActor }) {
  const { communicationApis } = useWorkspaceApis();
  const api = communicationApis[actor];
  const query = useWorkspaceQuery(() => api.getActivity(), actor);
  const { colors } = useKobbiTheme();
  return (
    <DemoWorkspace title="Activity history">
      <Text style={[styles.body, { color: colors.mutedText }]}>Visible account and workspace events. No location tracking or sensitive surveillance.</Text>
      {query.status === 'loading' ? <Text style={{ color: colors.mutedText }}>Loading activity…</Text> : null}
      {query.status === 'error' ? <ErrorScreen errorKind={query.errorKind} onRetry={query.retry} showsHeader={false} /> : null}
      {query.status === 'success' && query.data.length === 0 ? <EmptyState title="No activity yet" message="Your visible demo events will appear here." /> : null}
      {query.status === 'success' ? query.data.map(event => (
        <View key={event.id} style={[styles.card, { backgroundColor: colors.surface }]}>
          <Text style={[styles.heading, { color: colors.text }]}>{event.action.replaceAll('.', ' ')}</Text>
          <Text style={[styles.body, { color: colors.text }]}>{event.subject}</Text>
          <Text style={[styles.body, { color: colors.mutedText }]}>{event.actorName} · {event.outcome}</Text>
          <Text style={[styles.caption, { color: colors.mutedText }]}>{new Date(event.occurredAt).toLocaleString('en-NG')}</Text>
        </View>
      )) : null}
    </DemoWorkspace>
  );
}
