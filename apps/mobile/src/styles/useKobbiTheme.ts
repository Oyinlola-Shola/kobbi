import { useColorScheme } from 'react-native';
import { useBuyerSettings } from '../features/settings/api/buyerSettings';
import { darkColorPalette, lightColorPalette, type KobbiColorPalette } from './colorPalettes';

export type KobbiTheme = { colors: KobbiColorPalette; isDarkMode: boolean };

export function useKobbiTheme(): KobbiTheme {
  const systemColorScheme = useColorScheme();
  const { displayMode } = useBuyerSettings();
  const isDarkMode = displayMode === 'system' ? systemColorScheme === 'dark' : displayMode === 'dark';
  return { colors: isDarkMode ? darkColorPalette : lightColorPalette, isDarkMode };
}
