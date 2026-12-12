import { useColorScheme } from 'react-native';
import { darkColorPalette, lightColorPalette, type KobbiColorPalette } from './colorPalettes';

export type KobbiTheme = { colors: KobbiColorPalette; isDarkMode: boolean };

export function useKobbiTheme(): KobbiTheme {
  const isDarkMode = useColorScheme() === 'dark';
  return { colors: isDarkMode ? darkColorPalette : lightColorPalette, isDarkMode };
}
