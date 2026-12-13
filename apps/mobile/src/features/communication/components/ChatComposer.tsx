import type { SendChatMessageRequest } from '@kobbi/api-contracts';
import { useEffect, useRef, useState } from 'react';
import { StyleSheet, Text, TextInput, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';

export function ChatComposer({ conversationId, canReply, onSend }: {
  conversationId: string;
  canReply: boolean;
  onSend: (request: SendChatMessageRequest) => Promise<void>;
}) {
  const { colors } = useKobbiTheme();
  const { mode } = useWorkspaceApis();
  const [body, setBody] = useState('');
  const [pending, setPending] = useState<SendChatMessageRequest | null>(null);
  const [error, setError] = useState('');
  const [sending, setSending] = useState(false);
  const sessionIdentifier = useRef(`${Date.now()}-${Math.random().toString(36).slice(2)}`);
  const sequence = useRef(0);
  const inFlight = useRef(false);
  const mounted = useRef(true);
  useEffect(() => {
    mounted.current = true;
    return () => { mounted.current = false; };
  }, []);

  async function send() {
    if (!canReply || inFlight.current) {
      return;
    }
    const request = pending ?? {
      conversationId, body: body.trim(),
      clientMessageId: `mobile-${sessionIdentifier.current}-${++sequence.current}`,
    };
    inFlight.current = true;
    setPending(request);
    setSending(true);
    setError('');
    try {
      await onSend(request);
      if (mounted.current) {
        setBody('');
        setPending(null);
      }
    } catch {
      if (mounted.current) {
        setError(`${mode === 'demo' ? 'Not sent.' : 'Delivery not confirmed.'} Retry uses the same send identifier to avoid duplicates.`);
      }
    } finally {
      inFlight.current = false;
      if (mounted.current) {
        setSending(false);
      }
    }
  }

  return (
    <View style={styles.content}>
      <Text style={[styles.note, { color: colors.mutedText }]}>{mode === 'demo'
        ? 'In-memory demo delivery only. No read receipts or real-time server connection.'
        : 'Server delivery. No read receipts. Live updates require a configured authenticated transport.'}</Text>
      {canReply ? (
        <>
          <TextInput accessibilityLabel="Message" placeholder="Write a message" placeholderTextColor={colors.subtleText}
            value={body} onChangeText={setBody} multiline maxLength={4000} editable={!pending}
            style={[styles.input, { color: colors.text, borderColor: colors.border, backgroundColor: colors.surface }]} />
          {error ? <Text accessibilityRole="alert" style={[styles.note, { color: colors.text }]}>{error}</Text> : null}
          <PillButton label={pending && error ? 'Retry message' : 'Send message'} onPress={send}
            isLoading={sending} isDisabled={!body.trim() || sending} />
          {pending && error ? <PillButton label="Discard failed message" tone="outline" onPress={() => { setPending(null); setError(''); setBody(''); }} /> : null}
        </>
      ) : <Text style={[styles.note, { color: colors.text }]}>Read-only: reply permission is not granted.</Text>}
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.large, gap: spacing.small },
  input: { minHeight: 48, maxHeight: 120, borderWidth: 1, borderRadius: radii.card, padding: spacing.medium, fontSize: 16 },
  note: { fontSize: 12, lineHeight: 18 },
});
