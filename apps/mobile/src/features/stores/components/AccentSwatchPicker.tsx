import { storeAccentSwatches } from '@kobbi/mock-catalog';
import { StyleSheet, View } from 'react-native';
import { CheckIcon } from '../../../components/ui/icons/ActionIcons';
import { PressableScale } from '../../../components/ui/PressableScale';
import { spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { readableTextColor } from '../../../utils/colorContrast';

export function AccentSwatchPicker({ accentColor, onSelectAccent }: { accentColor: string; onSelectAccent: (accentColor: string) => void }) {
  const { colors } = useKobbiTheme();
  return (
    <View style={styles.row} accessibilityLabel="Accent colours">
      {storeAccentSwatches.map(swatch => {
        const isSelected = swatch.toLowerCase() === accentColor.toLowerCase();
        return (
          <PressableScale
            key={swatch}
            onPress={() => onSelectAccent(swatch)}
            accessibilityRole="radio"
            accessibilityLabel={`Accent colour ${swatch}`}
            accessibilityState={{ selected: isSelected }}
            pressedScale={0.86}
            style={[styles.swatch, { backgroundColor: swatch, borderColor: isSelected ? colors.text : 'transparent' }]}>
            {isSelected ? <CheckIcon color={readableTextColor(swatch)} size={18} /> : null}
          </PressableScale>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.medium, paddingHorizontal: spacing.screenEdge },
  swatch: { width: 44, height: 44, borderRadius: 22, borderWidth: 3, alignItems: 'center', justifyContent: 'center' },
});
