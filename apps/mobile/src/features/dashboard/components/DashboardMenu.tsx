import type { DashboardCapability, DashboardSection } from '@kobbi/api-contracts';
import { useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

export function DashboardMenu({ capabilities, selectedSection, onSelectSection }: {
  capabilities: DashboardCapability[];
  selectedSection: DashboardSection;
  onSelectSection: (section: DashboardSection) => void;
}) {
  const [isOpen, setIsOpen] = useState(false);
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  return (
    <>
      <PillButton label="Open dashboard menu" tone="outline" onPress={() => setIsOpen(true)} />
      {isOpen ? (
        <Modal transparent animationType="slide" onRequestClose={() => setIsOpen(false)}>
          <View style={styles.overlay}>
            <Pressable accessibilityRole="button" accessibilityLabel="Dismiss dashboard menu" style={styles.backdrop} onPress={() => setIsOpen(false)} />
            <View accessibilityViewIsModal style={[styles.drawer, { backgroundColor: colors.background, paddingTop: insets.top + spacing.large, paddingBottom: insets.bottom + spacing.large }]}>
              <Text accessibilityRole="header" style={[styles.title, { color: colors.text }]}>Dashboard menu</Text>
              <PillButton label="Close dashboard menu" tone="outline" onPress={() => setIsOpen(false)} />
              <ScrollView contentContainerStyle={styles.items}>
                {capabilities.map(capability => (
                  <Pressable key={capability.section} accessibilityRole="button" accessibilityLabel={capability.label}
                    accessibilityState={{ disabled: !capability.enabled, selected: selectedSection === capability.section }}
                    disabled={!capability.enabled}
                    onPress={() => {
                      if (capability.enabled) {
                        setIsOpen(false);
                        onSelectSection(capability.section);
                      }
                    }}
                    style={[styles.item, !capability.enabled && styles.disabled, { backgroundColor: selectedSection === capability.section ? colors.brandSoft : colors.surface }]}>
                    <Text style={[styles.label, { color: colors.text }]}>{capability.label}</Text>
                    {!capability.enabled ? <Text style={{ color: colors.mutedText }}>Unavailable</Text> : null}
                  </Pressable>
                ))}
              </ScrollView>
            </View>
          </View>
        </Modal>
      ) : null}
    </>
  );
}

const styles = StyleSheet.create({
  overlay: { flex: 1, flexDirection: 'row', justifyContent: 'flex-start' },
  backdrop: { position: 'absolute', top: 0, right: 0, bottom: 0, left: 0, backgroundColor: 'rgba(0, 0, 0, 0.5)' },
  drawer: { width: '82%', maxWidth: 360, padding: spacing.large, gap: spacing.medium },
  title: { fontSize: 20, fontWeight: '800' },
  items: { gap: spacing.small, paddingVertical: spacing.medium },
  item: { minHeight: 48, borderRadius: radii.card, padding: spacing.medium, justifyContent: 'center' },
  disabled: { opacity: 0.5 },
  label: { fontSize: 16, fontWeight: '700' },
});
