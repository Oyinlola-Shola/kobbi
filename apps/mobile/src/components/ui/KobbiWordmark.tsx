import { StyleSheet, Text } from 'react-native';
import { useKobbiTheme } from '../../styles/useKobbiTheme';

type KobbiWordmarkProperties = { size?: number; color?: string };

export function KobbiWordmark({ size = 28, color }: KobbiWordmarkProperties) {
  const { colors } = useKobbiTheme();
  return (
    <Text
      accessibilityRole="header"
      accessibilityLabel="Kobbi"
      style={[styles.wordmark, { fontSize: size, lineHeight: size * 1.15, letterSpacing: -size * 0.06, color: color ?? colors.brand }]}>
      kobbi
    </Text>
  );
}

const styles = StyleSheet.create({
  wordmark: { fontWeight: '900', fontFamily: 'System' },
});
