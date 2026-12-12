import type { ReactNode } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useIsRootScreen, useKobbiNavigation } from '../../app/navigation/NavigationContext';
import { spacing } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { ChevronIcon } from '../ui/icons/ActionIcons';
import { IconButton } from '../ui/IconButton';

type ScreenHeaderProperties = { title?: string; trailingAccessory?: ReactNode; backgroundColor?: string; textColor?: string };

export function ScreenHeader({ title, trailingAccessory, backgroundColor, textColor }: ScreenHeaderProperties) {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const insets = useSafeAreaInsets();
  const isRootScreen = useIsRootScreen();
  return (
    <View style={[styles.header, { paddingTop: insets.top + spacing.small, backgroundColor: backgroundColor ?? colors.background }]}>
      <View style={styles.side}>
        {isRootScreen ? null : (
          <IconButton accessibilityLabel="Go back" onPress={navigation.goBack} isRaised>
            <ChevronIcon direction="left" color={colors.text} size={20} />
          </IconButton>
        )}
      </View>
      <Text numberOfLines={1} accessibilityRole="header" style={[styles.title, { color: textColor ?? colors.text }]}>
        {title}
      </Text>
      <View style={[styles.side, styles.trailing]}>{trailingAccessory}</View>
    </View>
  );
}

const styles = StyleSheet.create({
  header: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: spacing.large, paddingBottom: spacing.small },
  side: { minWidth: 96, flexDirection: 'row' },
  trailing: { justifyContent: 'flex-end', gap: spacing.small },
  title: { flex: 1, textAlign: 'center', fontSize: 17, fontWeight: '700' },
});
