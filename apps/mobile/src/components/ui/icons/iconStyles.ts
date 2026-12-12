import { StyleSheet } from 'react-native';

export const iconStyles = StyleSheet.create({
  centered: { alignItems: 'center', justifyContent: 'center' },
  horizontallyCentered: { alignItems: 'center' },
  absolute: { position: 'absolute' },
  rotatedClockwise: { transform: [{ rotate: '45deg' }] },
  rotatedCounterClockwise: { transform: [{ rotate: '-45deg' }] },
  topLeft: { left: 0, top: 0 },
  topRight: { right: 0, top: 0 },
  openTop: { borderTopWidth: 0 },
  openBottom: { borderBottomWidth: 0 },
  wrappingGrid: { flexDirection: 'row', flexWrap: 'wrap', alignContent: 'space-between', justifyContent: 'space-between' },
});
