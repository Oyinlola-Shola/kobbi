import { useState } from 'react';
import { StyleSheet } from 'react-native';
import { softShadow } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { HeartIcon } from '../ui/icons/ActionIcons';
import { PressableScale } from '../ui/PressableScale';

export function SaveProductButton({ productTitle }: { productTitle: string }) {
  const { colors } = useKobbiTheme();
  const [isSaved, setIsSaved] = useState(false);
  return (
    <PressableScale
      onPress={() => setIsSaved(currentValue => !currentValue)}
      accessibilityLabel={isSaved ? `Remove ${productTitle} from saved items` : `Save ${productTitle}`}
      accessibilityState={{ selected: isSaved }}
      pressedScale={0.85}
      style={[styles.button, softShadow(colors.shadow)]}>
      <HeartIcon color={isSaved ? colors.danger : '#1a1f1d'} isFilled={isSaved} cutoutColor="#ffffff" size={18} />
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  button: { width: 34, height: 34, borderRadius: 17, alignItems: 'center', justifyContent: 'center', backgroundColor: '#ffffff' },
});
