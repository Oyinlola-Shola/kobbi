import { StyleSheet, View } from 'react-native';
import { softShadow } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

function CoinStack({ coinCount, offsetX, offsetY }: { coinCount: number; offsetX: number; offsetY: number }) {
  return (
    <View style={[styles.coinStack, { transform: [{ translateX: offsetX }, { translateY: offsetY }] }]}>
      {Array.from({ length: coinCount }, (_, coinIndex) => (
        <View key={coinIndex} style={[styles.coin, coinIndex > 0 && styles.stackedCoin]}>
          <View style={styles.coinInner} />
        </View>
      ))}
    </View>
  );
}

export function EscrowShieldIllustration() {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.stage} accessible={false}>
      <View style={[styles.halo, { backgroundColor: colors.pastelMint }]} />
      <View style={[styles.orbit, { borderColor: colors.brandSoft }]} />
      <CoinStack coinCount={4} offsetX={-104} offsetY={50} />
      <CoinStack coinCount={3} offsetX={104} offsetY={62} />
      <View style={[styles.shield, softShadow(colors.shadow, 'medium')]}>
        <View style={[styles.shieldTop, { backgroundColor: colors.brand }]} />
        <View style={[styles.shieldPoint, { backgroundColor: colors.brand }]} />
        <View style={styles.lock}>
          <View style={styles.shackle} />
          <View style={styles.lockBody}>
            <View style={[styles.keyhole, { backgroundColor: colors.brand }]} />
          </View>
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  stage: { width: 300, height: 260, alignItems: 'center', justifyContent: 'center' },
  halo: { position: 'absolute', width: 220, height: 220, borderRadius: 110 },
  orbit: { position: 'absolute', width: 260, height: 120, borderRadius: 60, borderWidth: 2, transform: [{ rotate: '-14deg' }] },
  shield: { width: 130, height: 156, alignItems: 'center' },
  shieldTop: { position: 'absolute', top: 0, width: 130, height: 104, borderTopLeftRadius: 40, borderTopRightRadius: 40, borderBottomLeftRadius: 16, borderBottomRightRadius: 16 },
  shieldPoint: { position: 'absolute', top: 54, width: 92, height: 92, borderRadius: 20, transform: [{ rotate: '45deg' }] },
  lock: { position: 'absolute', top: 34, alignItems: 'center' },
  shackle: { width: 38, height: 34, borderWidth: 7, borderBottomWidth: 0, borderColor: '#ffffff', borderTopLeftRadius: 19, borderTopRightRadius: 19 },
  lockBody: { width: 58, height: 46, borderRadius: 14, backgroundColor: '#ffffff', alignItems: 'center', justifyContent: 'center' },
  keyhole: { width: 10, height: 16, borderRadius: 5 },
  coinStack: { position: 'absolute', alignItems: 'center' },
  coin: { width: 58, height: 26, borderRadius: 13, backgroundColor: '#f6c453', borderWidth: 3, borderColor: '#e2a72e', alignItems: 'center', justifyContent: 'center' },
  stackedCoin: { marginTop: -16 },
  coinInner: { width: 30, height: 8, borderRadius: 4, backgroundColor: '#fbe1a1' },
});
