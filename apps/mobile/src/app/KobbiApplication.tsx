import { useState, type ComponentProps } from 'react';
import { StatusBar, StyleSheet, View } from 'react-native';
import { OnboardingScreen } from '../features/onboarding/screens/OnboardingScreen';
import { useKobbiTheme } from '../styles/useKobbiTheme';
import { TabNavigator } from './navigation/TabNavigator';
import { KobbiApplicationProviders } from './providers/KobbiApplicationProviders';

type KobbiApplicationProperties = Omit<ComponentProps<typeof KobbiApplicationProviders>, 'children'> & { hasSeenOnboarding?: boolean };

export function KobbiApplication({ hasSeenOnboarding = false, ...providerProperties }: KobbiApplicationProperties) {
  return (
    <KobbiApplicationProviders {...providerProperties}>
      <KobbiApplicationContent initialHasSeenOnboarding={hasSeenOnboarding} />
    </KobbiApplicationProviders>
  );
}

function KobbiApplicationContent({ initialHasSeenOnboarding }: { initialHasSeenOnboarding: boolean }) {
  const { colors, isDarkMode } = useKobbiTheme();
  const [hasSeenOnboarding, setHasSeenOnboarding] = useState(initialHasSeenOnboarding);
  return (
    <View style={[styles.container, { backgroundColor: colors.background }]}>
      <StatusBar barStyle={isDarkMode ? 'light-content' : 'dark-content'} />
      {hasSeenOnboarding ? <TabNavigator /> : <OnboardingScreen onFinish={() => setHasSeenOnboarding(true)} />}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
});
