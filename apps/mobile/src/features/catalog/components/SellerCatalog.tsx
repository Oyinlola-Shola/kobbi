import type { SellerProductDraft, SellerProductDraftInput } from '@kobbi/api-contracts';
import { useRef, useState } from 'react';
import { Text, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { useWorkspaceQuery } from '../../../hooks/useWorkspaceQuery';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { workspaceStyles } from '../../dashboard/components/DemoWorkspace';
import { useSellerProductsApi } from '../api';
import { sellerDraftNotice, sellerProductsUnavailable } from '../constants';
import { SellerDraftForm } from './SellerDraftForm';
import { SellerDraftList } from './SellerDraftList';

export function SellerCatalog({ storeSlug, mode }: { storeSlug: string; mode: 'demo' | 'http' }) {
  const { colors } = useKobbiTheme();
  if (mode === 'http') {
    return <View style={workspaceStyles.actions}>
      <Text accessibilityRole="header" style={[workspaceStyles.heading, { color: colors.text }]}>Manage products</Text>
      <Text accessibilityLiveRegion="polite" style={[workspaceStyles.body, { color: colors.text }]}>{sellerProductsUnavailable}</Text>
    </View>;
  }
  return <DemoSellerCatalog storeSlug={storeSlug} />;
}

function DemoSellerCatalog({ storeSlug }: { storeSlug: string }) {
  const api = useSellerProductsApi();
  const { colors } = useKobbiTheme();
  const [revision, setRevision] = useState(0);
  const [editing, setEditing] = useState<SellerProductDraft | 'new' | null>(null);
  const [saving, setSaving] = useState(false);
  const savingReference = useRef(false);
  const [message, setMessage] = useState('');
  const query = useWorkspaceQuery(() => api.listDrafts(storeSlug), `${storeSlug}:${revision}`);
  const save = async (input: SellerProductDraftInput) => {
    if (!editing || savingReference.current) return;
    savingReference.current = true;
    setSaving(true);
    setMessage('');
    try {
      if (editing === 'new') await api.createDraft(storeSlug, input);
      else await api.updateDraft(storeSlug, editing.id, input);
      setEditing(null);
      setRevision(value => value + 1);
      setMessage('Demo draft saved for this session only. It has not been published.');
    } catch {
      setMessage('Could not save this demo draft. Check your store access and try again.');
    } finally {
      savingReference.current = false;
      setSaving(false);
    }
  };
  return (
    <View style={workspaceStyles.actions}>
      <Text accessibilityRole="header" style={[workspaceStyles.heading, { color: colors.text }]}>Manage products</Text>
      <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>{sellerDraftNotice}</Text>
      {message ? <Text accessibilityLiveRegion="polite" style={[workspaceStyles.body, { color: colors.text }]}>{message}</Text> : null}
      {query.status === 'loading' ? <Text accessibilityRole="progressbar" style={{ color: colors.text }}>Loading demo drafts…</Text> : null}
      {query.status === 'error' ? <><Text accessibilityLiveRegion="polite" style={{ color: colors.danger }}>Could not load demo drafts. Check your store access and try again.</Text><PillButton label="Retry loading drafts" tone="outline" onPress={query.retry} /></> : null}
      {query.status === 'success' ? (
        <>
          {editing ? <SellerDraftForm key={editing === 'new' ? 'new' : editing.id} draft={editing === 'new' ? null : editing} saving={saving} onSave={save} onCancel={() => { setEditing(null); setMessage(''); }} /> : (
            <>
              <PillButton label="Create demo draft" onPress={() => { setMessage(''); setEditing('new'); }} />
              <SellerDraftList drafts={query.data} onEdit={draft => { setMessage(''); setEditing(draft); }} />
            </>
          )}
        </>
      ) : null}
    </View>
  );
}
