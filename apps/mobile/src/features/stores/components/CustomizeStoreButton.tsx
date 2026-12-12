import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { PillButton } from '../../../components/ui/PillButton';
import { useEditableStoreAppearance } from '../hooks/useEditableStoreAppearance';

export function CustomizeStoreButton({ storeSlug }: { storeSlug: string }) {
  const navigation = useKobbiNavigation();
  const editableAppearance = useEditableStoreAppearance(storeSlug);
  if (editableAppearance.status !== 'editable') {
    return null;
  }
  return (
    <PillButton
      label="Customize"
      tone="soft"
      size="compact"
      accessibilityLabel="Customize store appearance"
      testID="customize-store"
      onPress={() => navigation.navigate({ name: 'StoreAppearance', storeSlug })}
    />
  );
}
