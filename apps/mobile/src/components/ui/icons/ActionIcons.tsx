import { View } from 'react-native';
import { iconStyles } from './iconStyles';
import { defaultIconSize, strokeWidthForSize, type IconProperties } from './iconProperties';

type ChevronDirection = 'left' | 'right' | 'up' | 'down';

const chevronRotations: Record<ChevronDirection, string> = { left: '45deg', up: '135deg', right: '225deg', down: '315deg' };

export function ChevronIcon({ color, size = defaultIconSize, direction }: IconProperties & { direction: ChevronDirection }) {
  const stroke = strokeWidthForSize(size);
  const arm = size * 0.42;
  return (
    <View style={[iconStyles.centered, { width: size, height: size }]}>
      <View style={{ width: arm, height: arm, borderLeftWidth: stroke, borderBottomWidth: stroke, borderColor: color, borderBottomLeftRadius: stroke / 2, transform: [{ rotate: chevronRotations[direction] }] }} />
    </View>
  );
}

export function CrossIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const barStyle = [iconStyles.absolute, { width: size * 0.72, height: stroke, borderRadius: stroke, backgroundColor: color }];
  return (
    <View style={[iconStyles.centered, { width: size, height: size }]}>
      <View style={[barStyle, iconStyles.rotatedClockwise]} />
      <View style={[barStyle, iconStyles.rotatedCounterClockwise]} />
    </View>
  );
}

export function PlusIcon({ color, size = defaultIconSize, showsVerticalBar = true }: IconProperties & { showsVerticalBar?: boolean }) {
  const stroke = strokeWidthForSize(size);
  return (
    <View style={[iconStyles.centered, { width: size, height: size }]}>
      <View style={[iconStyles.absolute, { width: size * 0.62, height: stroke, borderRadius: stroke, backgroundColor: color }]} />
      {showsVerticalBar ? <View style={[iconStyles.absolute, { width: stroke, height: size * 0.62, borderRadius: stroke, backgroundColor: color }]} /> : null}
    </View>
  );
}

export function CheckIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  return (
    <View style={[iconStyles.centered, { width: size, height: size }]}>
      <View style={{ width: size * 0.3, height: size * 0.56, marginTop: -size * 0.12, borderRightWidth: stroke, borderBottomWidth: stroke, borderColor: color, borderBottomRightRadius: stroke / 2, transform: [{ rotate: '45deg' }] }} />
    </View>
  );
}

export function ShareIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const arrowHead = size * 0.3;
  return (
    <View style={[iconStyles.horizontallyCentered, { width: size, height: size }]}>
      <View style={[iconStyles.absolute, { bottom: size * 0.06, width: size * 0.7, height: size * 0.5, borderWidth: stroke, borderColor: color, borderBottomLeftRadius: size * 0.14, borderBottomRightRadius: size * 0.14 }, iconStyles.openTop]} />
      <View style={[iconStyles.absolute, { top: size * 0.08, width: stroke, height: size * 0.58, borderRadius: stroke, backgroundColor: color }]} />
      <View style={[iconStyles.absolute, { top: size * 0.1, width: arrowHead, height: arrowHead, borderLeftWidth: stroke, borderTopWidth: stroke, borderColor: color, transform: [{ rotate: '45deg' }] }]} />
    </View>
  );
}

export function HeartIcon({ color, size = defaultIconSize, isFilled, cutoutColor }: IconProperties & { isFilled: boolean; cutoutColor: string }) {
  return (
    <View style={[iconStyles.centered, { width: size, height: size }]}>
      <HeartShape color={color} size={size * 0.82} />
      {isFilled ? null : (
        <View style={iconStyles.absolute}>
          <HeartShape color={cutoutColor} size={size * 0.82 - strokeWidthForSize(size) * 2.4} />
        </View>
      )}
    </View>
  );
}

function HeartShape({ color, size }: { color: string; size: number }) {
  const lobe = size * 0.56;
  return (
    <View style={{ width: size, height: size, transform: [{ translateY: size * 0.06 }] }}>
      <View style={[iconStyles.absolute, { left: size * 0.22, top: size * 0.22, width: lobe, height: lobe, backgroundColor: color, transform: [{ rotate: '45deg' }], borderBottomRightRadius: size * 0.08 }]} />
      <View style={[iconStyles.absolute, iconStyles.topLeft, { width: lobe, height: lobe, borderRadius: lobe / 2, backgroundColor: color }]} />
      <View style={[iconStyles.absolute, iconStyles.topRight, { width: lobe, height: lobe, borderRadius: lobe / 2, backgroundColor: color }]} />
    </View>
  );
}
