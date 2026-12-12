import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Animated, Pressable, StyleSheet, Text, View } from 'react-native';
import { ChevronIcon } from '../../../components/ui/icons/ActionIcons';
import { radii, spacing, springConfiguration } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

type CollapsibleSectionProperties = { title: string; children: ReactNode; isInitiallyOpen?: boolean };

export function CollapsibleSection({ title, children, isInitiallyOpen = false }: CollapsibleSectionProperties) {
  const { colors } = useKobbiTheme();
  const [isOpen, setIsOpen] = useState(isInitiallyOpen);
  const openProgress = useRef(new Animated.Value(isInitiallyOpen ? 1 : 0)).current;

  useEffect(() => {
    Animated.spring(openProgress, { ...springConfiguration, toValue: isOpen ? 1 : 0 }).start();
  }, [isOpen, openProgress]);

  const rotate = openProgress.interpolate({ inputRange: [0, 1], outputRange: ['0deg', '180deg'] });
  const translateY = openProgress.interpolate({ inputRange: [0, 1], outputRange: [-8, 0] });

  return (
    <View style={[styles.section, { backgroundColor: colors.surface, borderColor: colors.border }]}>
      <Pressable onPress={() => setIsOpen(currentValue => !currentValue)} accessibilityRole="button" accessibilityState={{ expanded: isOpen }} accessibilityLabel={title} style={styles.header}>
        <Text style={[styles.title, { color: colors.text }]}>{title}</Text>
        <Animated.View style={{ transform: [{ rotate }] }}>
          <ChevronIcon direction="down" color={colors.text} size={18} />
        </Animated.View>
      </Pressable>
      {isOpen ? <Animated.View style={[styles.body, { opacity: openProgress, transform: [{ translateY }] }]}>{children}</Animated.View> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  section: { borderRadius: radii.card, borderWidth: 1, overflow: 'hidden' },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 60, paddingHorizontal: spacing.large + 4 },
  title: { fontSize: 17, fontWeight: '700' },
  body: { paddingHorizontal: spacing.large + 4, paddingBottom: spacing.large + 4, gap: spacing.medium },
});
