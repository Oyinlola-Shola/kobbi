import type { ReactNode } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';

type KobbiApplicationProvidersProperties = {
  children: ReactNode;
};

export function KobbiApplicationProviders({ children }: KobbiApplicationProvidersProperties) {
  return <SafeAreaProvider>{children}</SafeAreaProvider>;
}
