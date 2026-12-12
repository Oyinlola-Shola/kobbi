import type { StoreWordmarkStyle } from '@kobbi/api-contracts';
import { Platform, Text, type TextStyle } from 'react-native';

const serifFamily = Platform.select({ ios: 'Georgia', default: 'serif' });

const wordmarkStyles: Record<StoreWordmarkStyle, TextStyle> = {
  serif: { fontFamily: serifFamily, fontWeight: '600', letterSpacing: -0.5 },
  spacedCapitals: { fontWeight: '700', letterSpacing: 3, textTransform: 'uppercase' },
  heavy: { fontWeight: '900', letterSpacing: -1 },
  script: { fontFamily: serifFamily, fontStyle: 'italic', fontWeight: '500' },
  light: { fontWeight: '300', letterSpacing: 1 },
};

const centeredText: TextStyle = { textAlign: 'center' };

type StoreWordmarkProperties = { name: string; wordmarkStyle: StoreWordmarkStyle; color: string; size?: number; overrideStyle?: TextStyle };

export function StoreWordmark({ name, wordmarkStyle, color, size = 22, overrideStyle }: StoreWordmarkProperties) {
  return (
    <Text numberOfLines={2} style={[wordmarkStyles[wordmarkStyle], centeredText, { color, fontSize: size }, overrideStyle]}>
      {name}
    </Text>
  );
}
