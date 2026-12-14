import type { SellerProductDraft, SellerProductDraftInput } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Text, View } from 'react-native';
import { PillButton } from '../../../components/ui/PillButton';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { workspaceStyles } from '../../dashboard/components/DemoWorkspace';
import type { SellerDraftFormMode } from '../enums';
import type { SellerDraftFieldErrors, SellerDraftFields } from '../types';
import { emptySellerDraftFields, fieldsForDraft, validateSellerDraft } from '../validation';
import { SellerDraftField } from './SellerDraftField';

export function SellerDraftForm({ draft, onSave, onCancel, saving }: {
  draft: SellerProductDraft | null;
  onSave: (input: SellerProductDraftInput) => void;
  onCancel: () => void;
  saving: boolean;
}) {
  const { colors } = useKobbiTheme();
  const mode: SellerDraftFormMode = draft ? 'edit' : 'create';
  const [fields, setFields] = useState<SellerDraftFields>(() => draft ? fieldsForDraft(draft) : emptySellerDraftFields);
  const [errors, setErrors] = useState<SellerDraftFieldErrors>({});
  const change = (field: keyof SellerDraftFields, value: string) => {
    setFields(current => ({ ...current, [field]: value }));
    setErrors(current => ({ ...current, [field]: undefined }));
  };
  const submit = () => {
    const result = validateSellerDraft(fields);
    if (result.errors) {
      setErrors(result.errors);
    } else {
      onSave(result.input);
    }
  };
  return (
    <View style={[workspaceStyles.card, { backgroundColor: colors.surface }]}>
      <Text accessibilityRole="header" style={[workspaceStyles.heading, { color: colors.text }]}>{mode === 'edit' ? 'Edit demo draft' : 'Create demo draft'}</Text>
      <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>Add product details, then save a draft. Price is in naira; quantity is a whole number.</Text>
      <SellerDraftField label="Product name" value={fields.name} onChange={value => change('name', value)} error={errors.name} />
      <SellerDraftField label="Description" value={fields.description} onChange={value => change('description', value)} error={errors.description} multiline />
      <SellerDraftField label="Price (NGN)" value={fields.price} onChange={value => change('price', value)} error={errors.price} keyboardType="decimal-pad" />
      <SellerDraftField label="Quantity" value={fields.quantity} onChange={value => change('quantity', value)} error={errors.quantity} keyboardType="number-pad" />
      <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>Photos: paste public image URLs, one per line. Native file upload is not available. URLs are optional.</Text>
      <SellerDraftField label="Photo URLs" value={fields.photoUrls} onChange={value => change('photoUrls', value)} error={errors.photoUrls} multiline keyboardType="url" />
      <PillButton label="Save demo draft" onPress={submit} isLoading={saving} />
      <PillButton label="Cancel draft editing" tone="outline" onPress={onCancel} isDisabled={saving} />
    </View>
  );
}
