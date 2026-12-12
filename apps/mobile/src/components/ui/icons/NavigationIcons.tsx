import { View } from 'react-native';
import { iconStyles } from './iconStyles';
import { defaultIconSize, strokeWidthForSize, type IconProperties } from './iconProperties';

export function HomeIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const roofSide = size * 0.56;
  return (
    <View style={[iconStyles.horizontallyCentered, { width: size, height: size }]}>
      <View style={[iconStyles.absolute, { top: size * 0.12, width: roofSide, height: roofSide, borderTopWidth: stroke, borderLeftWidth: stroke, borderColor: color, borderTopLeftRadius: stroke, transform: [{ rotate: '45deg' }] }]} />
      <View style={[iconStyles.absolute, { bottom: size * 0.08, width: size * 0.62, height: size * 0.48, borderWidth: stroke, borderColor: color, borderBottomLeftRadius: size * 0.14, borderBottomRightRadius: size * 0.14 }, iconStyles.openTop]} />
    </View>
  );
}

export function ExploreIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const cell = size * 0.38;
  const cellStyle = { width: cell, height: cell, borderWidth: stroke, borderColor: color, borderRadius: cell * 0.34 };
  return (
    <View style={[iconStyles.wrappingGrid, { width: size, height: size, padding: size * 0.06 }]}>
      <View style={cellStyle} />
      <View style={[cellStyle, { borderRadius: cell / 2 }]} />
      <View style={[cellStyle, { borderRadius: cell / 2 }]} />
      <View style={cellStyle} />
    </View>
  );
}

export function SearchIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const lens = size * 0.62;
  return (
    <View style={{ width: size, height: size }}>
      <View style={[iconStyles.absolute, { top: size * 0.08, left: size * 0.08, width: lens, height: lens, borderRadius: lens / 2, borderWidth: stroke, borderColor: color }]} />
      <View style={[iconStyles.absolute, { bottom: size * 0.16, right: size * 0.02, width: size * 0.34, height: stroke, borderRadius: stroke, backgroundColor: color, transform: [{ rotate: '45deg' }] }]} />
    </View>
  );
}

export function BagIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const handleWidth = size * 0.4;
  return (
    <View style={[iconStyles.horizontallyCentered, { width: size, height: size }]}>
      <View style={[iconStyles.absolute, { top: size * 0.06, width: handleWidth, height: size * 0.36, borderWidth: stroke, borderColor: color, borderTopLeftRadius: handleWidth / 2, borderTopRightRadius: handleWidth / 2 }, iconStyles.openBottom]} />
      <View style={[iconStyles.absolute, { bottom: size * 0.06, width: size * 0.78, height: size * 0.6, borderWidth: stroke, borderColor: color, borderRadius: size * 0.16 }]} />
    </View>
  );
}

export function PersonIcon({ color, size = defaultIconSize }: IconProperties) {
  const stroke = strokeWidthForSize(size);
  const head = size * 0.4;
  const shoulders = size * 0.78;
  return (
    <View style={[iconStyles.horizontallyCentered, { width: size, height: size }]}>
      <View style={[iconStyles.absolute, { top: size * 0.04, width: head, height: head, borderRadius: head / 2, borderWidth: stroke, borderColor: color }]} />
      <View style={[iconStyles.absolute, { bottom: size * 0.04, width: shoulders, height: size * 0.38, borderWidth: stroke, borderBottomWidth: stroke, borderColor: color, borderTopLeftRadius: shoulders / 2, borderTopRightRadius: shoulders / 2, borderBottomLeftRadius: size * 0.08, borderBottomRightRadius: size * 0.08 }]} />
    </View>
  );
}
