import { StyleSheet, View } from 'react-native';
import { CheckIcon } from '../../../components/ui/icons/ActionIcons';
import { softShadow } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const routeStopCount = 4;

export function ParcelRouteIllustration() {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.stage} accessible={false}>
      <View style={[styles.halo, { backgroundColor: colors.pastelPeach }]} />
      <View style={[styles.timelineCard, softShadow(colors.shadow, 'medium'), { backgroundColor: colors.surface }]}>
        {Array.from({ length: routeStopCount }, (_, stopIndex) => {
          const isFinalStop = stopIndex === routeStopCount - 1;
          return (
            <View key={stopIndex} style={styles.stop}>
              <View style={styles.stopMarkerColumn}>
                <View style={[styles.stopMarker, { backgroundColor: isFinalStop ? colors.brand : colors.brandSoft, borderColor: colors.brand }]}>
                  {isFinalStop ? <CheckIcon color={colors.brandContrast} size={14} /> : null}
                </View>
                {isFinalStop ? null : <View style={[styles.connector, { backgroundColor: colors.brandSoft }]} />}
              </View>
              <View style={styles.stopLines}>
                <View style={[styles.stopLine, { width: 70 + stopIndex * 6, backgroundColor: colors.surfaceMuted }]} />
                <View style={[styles.stopLine, styles.shortStopLine, { backgroundColor: colors.surfaceMuted }]} />
              </View>
            </View>
          );
        })}
      </View>
      <View style={[styles.parcel, softShadow(colors.shadow, 'medium')]}>
        <View style={styles.parcelLid} />
        <View style={styles.tape} />
        <View style={styles.label} />
      </View>
      <View style={[styles.pin, { backgroundColor: colors.danger }]}>
        <View style={styles.pinDot} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  stage: { width: 300, height: 260, alignItems: 'center', justifyContent: 'center' },
  halo: { position: 'absolute', width: 230, height: 230, borderRadius: 115 },
  timelineCard: { position: 'absolute', left: 24, top: 30, width: 168, borderRadius: 26, padding: 16, transform: [{ rotate: '-4deg' }] },
  stop: { flexDirection: 'row', gap: 10 },
  stopMarkerColumn: { alignItems: 'center' },
  stopMarker: { width: 22, height: 22, borderRadius: 11, borderWidth: 2, alignItems: 'center', justifyContent: 'center' },
  connector: { width: 4, height: 18, borderRadius: 2 },
  stopLines: { gap: 5, paddingTop: 3 },
  stopLine: { height: 7, borderRadius: 4 },
  shortStopLine: { width: 40 },
  parcel: { position: 'absolute', right: 26, bottom: 30, width: 112, height: 96, borderRadius: 20, backgroundColor: '#d9a066', overflow: 'hidden', transform: [{ rotate: '6deg' }] },
  parcelLid: { height: 26, backgroundColor: '#c98d52' },
  tape: { position: 'absolute', left: 46, top: 0, bottom: 0, width: 20, backgroundColor: '#f3d7a8' },
  label: { position: 'absolute', right: 12, bottom: 12, width: 30, height: 20, borderRadius: 6, backgroundColor: '#ffffff' },
  pin: { position: 'absolute', right: 52, top: 20, width: 40, height: 40, borderTopLeftRadius: 20, borderTopRightRadius: 20, borderBottomLeftRadius: 20, borderBottomRightRadius: 4, transform: [{ rotate: '45deg' }], alignItems: 'center', justifyContent: 'center' },
  pinDot: { width: 14, height: 14, borderRadius: 7, backgroundColor: '#ffffff' },
});
