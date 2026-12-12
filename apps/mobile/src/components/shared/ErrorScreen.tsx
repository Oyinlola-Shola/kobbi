import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useKobbiNavigation } from '../../app/navigation/NavigationContext';
import type { ErrorKind } from '../../app/routes/routeDefinitions';
import { spacing } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { ScreenHeader } from '../layouts/ScreenHeader';
import { EmptyState } from './EmptyState';

const errorCopy: Record<ErrorKind, { code: string; title: string; message: string }> = {
  offline: { code: 'Offline', title: 'You are offline', message: 'Check your connection, then try again. Your cart is safe.' },
  serverError: { code: '500', title: 'Something went wrong', message: 'Kobbi had trouble loading this. Please try again in a moment.' },
  notFound: { code: '404', title: 'We could not find that', message: 'It may have moved or is no longer available. There is plenty more to discover.' },
};

type ErrorScreenProperties = { errorKind: ErrorKind; onRetry?: () => void; showsHeader?: boolean };

export function ErrorScreen({ errorKind, onRetry, showsHeader = true }: ErrorScreenProperties) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const copy = errorCopy[errorKind];
  return (
    <View style={[styles.screen, { backgroundColor: colors.background }]}>
      {showsHeader ? <ScreenHeader /> : null}
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={[styles.code, { color: colors.brand }]}>{copy.code}</Text>
        <EmptyState
          iconKind={errorKind === 'notFound' ? 'search' : 'warning'}
          title={copy.title}
          message={copy.message}
          actionLabel={onRetry ? 'Try again' : 'Take me home'}
          onPressAction={onRetry ?? (() => navigation.navigate({ name: 'Home' }))}
          secondaryActionLabel={onRetry ? 'Take me home' : undefined}
          onPressSecondaryAction={onRetry ? () => navigation.navigate({ name: 'Home' }) : undefined}
        />
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { flexGrow: 1, justifyContent: 'center', paddingVertical: spacing.huge },
  code: { fontSize: 64, fontWeight: '900', letterSpacing: -3, textAlign: 'center', opacity: 0.9 },
});
