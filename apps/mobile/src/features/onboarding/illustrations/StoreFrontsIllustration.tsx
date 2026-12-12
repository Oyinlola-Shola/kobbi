import { StyleSheet, View } from 'react-native';
import { softShadow } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const stripeColor = '#ffffff';

type ShopFrontProperties = { awningColor: string; bodyColor: string; doorColor: string; width: number; rotation: string; offsetX: number; offsetY: number };

function ShopFront({ awningColor, bodyColor, doorColor, width, rotation, offsetX, offsetY }: ShopFrontProperties) {
  const { colors } = useKobbiTheme();
  const scallopCount = 5;
  const scallopSize = width / scallopCount;
  return (
    <View style={[styles.front, softShadow(colors.shadow, 'medium'), { width, backgroundColor: bodyColor, transform: [{ translateX: offsetX }, { translateY: offsetY }, { rotate: rotation }] }]}>
      <View style={[styles.awning, { height: scallopSize * 0.9 }]}>
        {Array.from({ length: scallopCount }, (_, scallopIndex) => (
          <View
            key={scallopIndex}
            style={{ width: scallopSize, height: scallopSize, borderBottomLeftRadius: scallopSize / 2, borderBottomRightRadius: scallopSize / 2, backgroundColor: scallopIndex % 2 === 0 ? awningColor : stripeColor }}
          />
        ))}
      </View>
      <View style={styles.facade}>
        <View style={[styles.window, { backgroundColor: colors.pastelSky }]}>
          <View style={[styles.windowShelf, { backgroundColor: awningColor }]} />
        </View>
        <View style={[styles.door, { backgroundColor: doorColor }]}>
          <View style={styles.doorKnob} />
        </View>
      </View>
    </View>
  );
}

export function StoreFrontsIllustration() {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.stage} accessible={false}>
      <View style={[styles.sun, { backgroundColor: colors.pastelButter }]} />
      <View style={[styles.ground, { backgroundColor: colors.pastelMint }]} />
      <ShopFront awningColor="#c2547a" bodyColor="#fbe9f0" doorColor="#8a3a5a" width={120} rotation="-8deg" offsetX={-74} offsetY={18} />
      <ShopFront awningColor="#3c4b8c" bodyColor="#e7ecfb" doorColor="#26305e" width={120} rotation="7deg" offsetX={74} offsetY={22} />
      <ShopFront awningColor={colors.brand} bodyColor="#ffffff" doorColor="#0b5a46" width={140} rotation="0deg" offsetX={0} offsetY={0} />
    </View>
  );
}

const styles = StyleSheet.create({
  stage: { width: 300, height: 260, alignItems: 'center', justifyContent: 'center' },
  sun: { position: 'absolute', top: 6, right: 40, width: 64, height: 64, borderRadius: 32 },
  ground: { position: 'absolute', bottom: 8, width: 280, height: 64, borderRadius: 32 },
  front: { position: 'absolute', borderRadius: 24, overflow: 'hidden', paddingBottom: 12 },
  awning: { flexDirection: 'row', overflow: 'visible' },
  facade: { flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', paddingHorizontal: 14, paddingTop: 16, gap: 10 },
  window: { flex: 1, height: 48, borderRadius: 12, justifyContent: 'flex-end', padding: 6 },
  windowShelf: { height: 6, borderRadius: 3, opacity: 0.6 },
  door: { width: 34, height: 62, borderTopLeftRadius: 17, borderTopRightRadius: 17, borderBottomLeftRadius: 6, borderBottomRightRadius: 6, justifyContent: 'center', alignItems: 'flex-end', paddingRight: 6 },
  doorKnob: { width: 6, height: 6, borderRadius: 3, backgroundColor: '#ffffff' },
});
