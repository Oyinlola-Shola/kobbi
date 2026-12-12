import { ScrollView, StyleSheet } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { ScreenHeader } from '../../../components/layouts/ScreenHeader';
import { EmptyState } from '../../../components/shared/EmptyState';

export function OrdersScreen() {
  const navigation = useKobbiNavigation();
  return (
    <>
      <ScreenHeader title="Orders" />
      <ScrollView contentContainerStyle={styles.content}>
        <EmptyState
          iconKind="bag"
          title="No orders yet"
          message="When you buy from a store, you can track each step here and confirm receipt to release the payment."
          actionLabel="Start shopping"
          onPressAction={() => navigation.switchTab('home')}
        />
      </ScrollView>
    </>
  );
}

const styles = StyleSheet.create({
  content: { flexGrow: 1, justifyContent: 'center' },
});
