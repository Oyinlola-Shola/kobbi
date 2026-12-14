import { useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ChevronIcon, CrossIcon } from '../../../components/ui/icons/ActionIcons';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { updateBuyerSettings, useBuyerSettings, type BuyerSettings } from '../api/buyerSettings';
import { HelpCentre } from '../components/HelpCentre';
import { SettingsOption } from '../components/SettingsOption';

type SettingsPage = 'settings' | 'help' | 'currency' | 'language' | 'displayMode';
type InitialPage = 'settings' | 'help';

const pageTitles: Record<SettingsPage, string> = {
  settings: 'Settings',
  help: 'Help centre',
  currency: 'Currency',
  language: 'Language',
  displayMode: 'Display mode',
};

const currencies: { value: BuyerSettings['currency']; label: string }[] = [
  { value: 'NGN', label: 'Nigerian naira (NGN)' },
  { value: 'USD', label: 'US dollar (USD)' },
  { value: 'GBP', label: 'British pound (GBP)' },
  { value: 'EUR', label: 'Euro (EUR)' },
];

const languages: BuyerSettings['language'][] = ['English (Nigeria)', 'Yoruba', 'Igbo', 'Hausa', 'Nigerian Pidgin', 'French'];
const modes: { value: BuyerSettings['displayMode']; label: string; description: string }[] = [
  { value: 'system', label: 'System default', description: 'Follow your device settings' },
  { value: 'light', label: 'Light', description: 'Use a light appearance' },
  { value: 'dark', label: 'Dark', description: 'Use a dark appearance' },
];

export function BuyerSettingsModal({ initialPage, onClose }: { initialPage: InitialPage; onClose: () => void }) {
  const [page, setPage] = useState<SettingsPage>(initialPage);
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const settings = useBuyerSettings();
  const goBack = () => page === initialPage ? onClose() : setPage('settings');

  return (
    <Modal visible animationType="slide" onRequestClose={goBack}>
      <View style={[styles.container, { backgroundColor: colors.background, paddingTop: insets.top }]}>
        <View style={styles.header}>
          <Pressable accessibilityRole="button" accessibilityLabel={page === initialPage ? (page === 'help' ? 'Close help centre' : 'Close settings') : 'Back to settings'}
            onPress={goBack} style={styles.headerButton}>
            {page === initialPage ? <CrossIcon color={colors.text} size={22} /> : <ChevronIcon direction="left" color={colors.text} size={22} />}
          </Pressable>
          <Text accessibilityRole="header" style={[styles.headerTitle, { color: colors.text }]}>{pageTitles[page]}</Text>
          <View style={styles.headerButton} />
        </View>
        <ScrollView contentContainerStyle={[styles.content, { paddingBottom: insets.bottom + spacing.huge }]}>
          {page === 'settings' ? (
            <>
              <Text style={[typography.body, { color: colors.mutedText }]}>Your choices last for this app session and are not saved to your account.</Text>
              <SettingsLink label="Currency" value={settings.currency} onPress={() => setPage('currency')} />
              <SettingsLink label="Language" value={settings.language} onPress={() => setPage('language')} />
              <SettingsLink label="Display mode" value={modes.find(mode => mode.value === settings.displayMode)?.label ?? 'System default'} onPress={() => setPage('displayMode')} />
              <SettingsLink label="Help centre" value="Common questions" onPress={() => setPage('help')} />
            </>
          ) : null}
          {page === 'currency' ? (
            <>
              <Text style={[styles.explanation, { color: colors.mutedText }]}>Choose a preference for this session. Prices are shown in their original currency; conversion is not available.</Text>
              {currencies.map(currency => <SettingsOption key={currency.value} label={currency.label} selected={settings.currency === currency.value} onPress={() => updateBuyerSettings({ currency: currency.value })} />)}
            </>
          ) : null}
          {page === 'language' ? (
            <>
              <Text style={[styles.explanation, { color: colors.mutedText }]}>Choose a preference for this session. The app remains in English; translations are not available.</Text>
              {languages.map(language => <SettingsOption key={language} label={language} selected={settings.language === language} onPress={() => updateBuyerSettings({ language })} />)}
            </>
          ) : null}
          {page === 'displayMode' ? (
            <>
              <Text style={[styles.explanation, { color: colors.mutedText }]}>Choose how Kobbi looks on this device for this app session.</Text>
              {modes.map(mode => <SettingsOption key={mode.value} label={mode.label} description={mode.description} selected={settings.displayMode === mode.value} onPress={() => updateBuyerSettings({ displayMode: mode.value })} />)}
            </>
          ) : null}
          {page === 'help' ? <HelpCentre /> : null}
        </ScrollView>
      </View>
    </Modal>
  );
}

function SettingsLink({ label, value, onPress }: { label: string; value: string; onPress: () => void }) {
  const { colors } = useKobbiTheme();
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} accessibilityHint={value} onPress={onPress}
      style={[styles.link, { backgroundColor: colors.surface }]}>
      <View style={styles.linkText}>
        <Text style={[styles.linkLabel, { color: colors.text }]}>{label}</Text>
        <Text style={[styles.value, { color: colors.mutedText }]}>{value}</Text>
      </View>
      <ChevronIcon direction="right" color={colors.mutedText} size={16} />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: spacing.large },
  headerButton: { width: 48, height: 48, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { flex: 1, textAlign: 'center', fontSize: 17, fontWeight: '700' },
  content: { paddingHorizontal: spacing.screenEdge, paddingTop: spacing.large, gap: spacing.small },
  explanation: { fontSize: 14, lineHeight: 21, marginBottom: spacing.small },
  link: { minHeight: 68, flexDirection: 'row', alignItems: 'center', gap: spacing.medium, padding: spacing.large, borderRadius: radii.medium },
  linkText: { flex: 1, gap: spacing.extraSmall },
  linkLabel: { fontSize: 16, fontWeight: '700' },
  value: { fontSize: 13 },
});
