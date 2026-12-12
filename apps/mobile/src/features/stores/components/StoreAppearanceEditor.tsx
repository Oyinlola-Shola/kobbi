import type { ProductSummary, StoreAppearance, StoreProfile } from '@kobbi/api-contracts';
import { useState } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useCatalogApi, useCatalogRevision } from '../../../app/providers/CatalogApiProvider';
import { PillButton } from '../../../components/ui/PillButton';
import { SectionHeader } from '../../../components/ui/SectionHeader';
import { spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { readHttpStatusCode } from '../../../utils/readHttpStatusCode';
import { ColorThemePicker } from './ColorThemePicker';
import { StoreAppearancePreview } from './StoreAppearancePreview';
import { TemplateGallery } from './TemplateGallery';

type SaveStatus = 'idle' | 'saving' | 'saved' | 'failed' | 'forbidden';

type StoreAppearanceEditorProperties = {
  store: StoreProfile;
  products: ProductSummary[];
  initialAppearance: StoreAppearance;
  mainCategory: { slug: string; name: string } | null;
};

export function StoreAppearanceEditor({ store, products, initialAppearance, mainCategory }: StoreAppearanceEditorProperties) {
  const { colors } = useKobbiTheme();
  const catalogApi = useCatalogApi();
  const { markCatalogChanged } = useCatalogRevision();
  const navigation = useKobbiNavigation();
  const [appearance, setAppearance] = useState(initialAppearance);
  const [saveStatus, setSaveStatus] = useState<SaveStatus>('idle');

  const updateAppearance = (changes: Partial<StoreAppearance>) => {
    setAppearance(currentAppearance => ({ ...currentAppearance, ...changes }));
    setSaveStatus('idle');
  };

  const save = async () => {
    setSaveStatus('saving');
    try {
      setAppearance(await catalogApi.updateStoreAppearance(store.slug, appearance));
      markCatalogChanged();
      setSaveStatus('saved');
    } catch (error: unknown) {
      setSaveStatus(readHttpStatusCode(error) === 403 ? 'forbidden' : 'failed');
    }
  };

  const statusMessages: Record<SaveStatus, string | null> = {
    idle: null,
    saving: null,
    saved: 'Saved. Buyers now see this look on your store.',
    failed: 'We could not save your changes. Please try again.',
    forbidden: 'Only the store owner can change its theme.',
  };

  return (
    <ScrollView contentContainerStyle={styles.content}>
      <Text style={[typography.body, styles.intro, { color: colors.mutedText }]}>Choose how {store.name} looks to buyers. Changes show in the preview before you save.</Text>
      <StoreAppearancePreview store={store} appearance={appearance} products={products} />
      <View>
        <SectionHeader title="Template" />
        <TemplateGallery appearance={appearance} onSelectTemplate={themeTemplate => updateAppearance({ themeTemplate })} />
      </View>
      <ColorThemePicker mainCategory={mainCategory} selectedColorTheme={appearance.colorTheme} onSelectColorTheme={colorTheme => updateAppearance({ colorTheme })} />
      <View style={styles.actions}>
        {statusMessages[saveStatus] ? (
          <Text accessibilityLiveRegion="polite" style={[styles.status, { color: saveStatus === 'failed' || saveStatus === 'forbidden' ? colors.danger : colors.brand }]}>
            {statusMessages[saveStatus]}
          </Text>
        ) : null}
        <PillButton label="Save appearance" size="large" isLoading={saveStatus === 'saving'} onPress={save} testID="save-appearance" />
        <PillButton label="View store" tone="soft" onPress={() => navigation.navigate({ name: 'Store', storeSlug: store.slug })} />
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { gap: spacing.extraLarge, paddingBottom: spacing.huge * 2 },
  intro: { paddingHorizontal: spacing.screenEdge },
  actions: { paddingHorizontal: spacing.screenEdge, gap: spacing.medium },
  status: { fontSize: 14, fontWeight: '600', textAlign: 'center' },
});
