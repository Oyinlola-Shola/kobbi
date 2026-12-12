import { ScrollView, StyleSheet } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { EmptyState } from '../../../components/shared/EmptyState';

export function SavedItemsScreen() {
  const navigation = useKobbiNavigation();
  return (
    <>
      <ScreenHeader title="Saved items" />
      <ScrollView contentContainerStyle={styles.content}>
        <EmptyState iconKind="heart" title="Nothing saved yet" message="Tap the heart on any product to keep it here for later." actionLabel="Explore categories" onPressAction={() => navigation.switchTab('explore')} />
      </ScrollView>
    </>
  );
}

const styles = StyleSheet.create({
  content: { flexGrow: 1, justifyContent: 'center' },
});
