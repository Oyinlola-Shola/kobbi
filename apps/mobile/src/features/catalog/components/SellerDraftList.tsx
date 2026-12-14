import type { SellerProductDraft } from '@kobbi/api-contracts';
import { Image, StyleSheet, Text, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { formatMinorCurrencyAmount } from '../../../utils/formatMinorCurrencyAmount';
import { workspaceStyles } from '../../dashboard/components/DemoWorkspace';

export function SellerDraftList({ drafts, onEdit }: { drafts: SellerProductDraft[]; onEdit: (draft: SellerProductDraft) => void }) {
  const { colors } = useKobbiTheme();
  return (
    <>
      {drafts.length === 0 ? <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>No demo drafts yet. Create one to try the product walkthrough.</Text> : null}
      {drafts.map(draft => (
        <View key={draft.id} style={[workspaceStyles.card, { backgroundColor: colors.surface }]}>
          <Text style={[workspaceStyles.caption, { color: colors.mutedText }]}>Demo draft · Not published</Text>
          <Text accessibilityRole="header" style={[workspaceStyles.heading, { color: colors.text }]}>{draft.name}</Text>
          {draft.photoUrls[0] ? <Image source={{ uri: draft.photoUrls[0] }} accessibilityLabel={`Photo for ${draft.name}`} style={styles.photo} /> : null}
          <Text style={[workspaceStyles.body, { color: colors.text }]}>{formatMinorCurrencyAmount(draft.price)} · Quantity: {draft.quantity}</Text>
          <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>{draft.description}</Text>
          <Text style={[workspaceStyles.caption, { color: colors.mutedText }]}>{draft.photoUrls.length} photo URL{draft.photoUrls.length === 1 ? '' : 's'}</Text>
          <PillButton label={`Edit ${draft.name}`} tone="outline" onPress={() => onEdit(draft)} />
        </View>
      ))}
    </>
  );
}

const styles = StyleSheet.create({
  photo: { width: 96, height: 96, borderRadius: 12 },
});
