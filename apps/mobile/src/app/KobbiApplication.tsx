import { StatusBar, StyleSheet, Text, useColorScheme, View } from 'react-native';
import { KobbiApplicationProviders } from './providers/KobbiApplicationProviders';

export function KobbiApplication() {
  const isDarkMode = useColorScheme() === 'dark';

  return (
    <KobbiApplicationProviders>
      <StatusBar barStyle={isDarkMode ? 'light-content' : 'dark-content'} />
      <View style={styles.container}>
        <Text accessibilityRole="header" style={styles.title}>
          Kobbi
        </Text>
      </View>
    </KobbiApplicationProviders>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: {
    fontSize: 28,
    fontWeight: '600',
  },
});
