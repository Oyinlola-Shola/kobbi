import { useState } from 'react';
import { KeyboardAvoidingView, Modal, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { reviewMaximumLength, reviewRatingOptions } from '../constants';
import { reviewErrors } from '../errors';
import type { ReviewReminderState } from '../types';

export function ReviewReminderModal({ state }: { state: ReviewReminderState }) {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const [rating, setRating] = useState(0);
  const [body, setBody] = useState('');
  const [validationError, setValidationError] = useState<string | null>(null);
  if (!state.reminder) {
    return null;
  }
  const submit = () => {
    if (!rating) {
      setValidationError(reviewErrors.rating);
      return;
    }
    setValidationError(null);
    state.submit({ rating, body: body.trim() });
  };
  const close = state.submitted ? state.closeSuccess : state.snooze;
  return (
    <Modal visible animationType="slide" onRequestClose={close} accessibilityViewIsModal>
      <KeyboardAvoidingView style={[styles.container, { backgroundColor: colors.background }]} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.extraLarge, paddingBottom: insets.bottom + spacing.extraLarge }]}>
          {state.submitted ? (
            <>
              <Text accessibilityRole="header" style={[styles.title, { color: colors.text }]}>Thank you for your review</Text>
              <Text style={[styles.description, { color: colors.mutedText }]}>Your review has been submitted.</Text>
              <PillButton label="Done" onPress={state.closeSuccess} />
            </>
          ) : (
            <>
              <Text style={[styles.eyebrow, { color: colors.mutedText }]}>YOUR EXPERIENCE MATTERS</Text>
              <Text accessibilityRole="header" style={[styles.title, { color: colors.text }]}>How was your purchase?</Text>
              <Text style={[styles.description, { color: colors.mutedText }]}>Share your experience with {state.reminder.productName} from {state.reminder.storeName}.</Text>
              <Text style={[styles.label, { color: colors.text }]}>Your rating</Text>
              <View accessibilityRole="radiogroup" accessibilityLabel="Your rating" style={styles.ratings}>
                {reviewRatingOptions.map(option => (
                  <Pressable key={option} accessibilityRole="radio" accessibilityLabel={`${option} ${option === 1 ? 'star' : 'stars'}`}
                    accessibilityState={{ checked: rating === option, disabled: state.isBusy }} disabled={state.isBusy}
                    onPress={() => { setRating(option); setValidationError(null); }}
                    style={[styles.star, { backgroundColor: rating === option ? colors.brand : colors.surfaceMuted }]}>
                    <Text style={[styles.starText, { color: rating === option ? colors.brandContrast : colors.text }]}>{option}</Text>
                  </Pressable>
                ))}
              </View>
              <Text style={[styles.label, { color: colors.text }]}>Your review (optional)</Text>
              <TextInput accessibilityLabel="Your review, optional" editable={!state.isBusy} multiline maxLength={reviewMaximumLength}
                value={body} onChangeText={setBody} placeholder="What would you like other buyers to know?"
                placeholderTextColor={colors.mutedText} textAlignVertical="top"
                style={[styles.input, { color: colors.text, borderColor: colors.border, backgroundColor: colors.surface }]} />
              {(validationError || state.error) ? <Text accessibilityRole="alert" accessibilityLiveRegion="polite" style={[styles.error, { color: colors.text }]}>{validationError || state.error}</Text> : null}
              <PillButton label="Submit review" onPress={submit} isLoading={state.isBusy} isDisabled={state.isBusy} />
              <PillButton label="Remind me later" tone="soft" onPress={state.snooze} isDisabled={state.isBusy} />
              <PillButton label="Don't remind me again" tone="outline" onPress={state.dismiss} isDisabled={state.isBusy} />
            </>
          )}
        </ScrollView>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  content: { flexGrow: 1, paddingHorizontal: spacing.screenEdge, gap: spacing.large, justifyContent: 'center' },
  eyebrow: { fontSize: 12, fontWeight: '700', letterSpacing: 1 },
  title: { fontSize: 30, lineHeight: 36, fontWeight: '800', letterSpacing: -0.6 },
  description: { fontSize: 16, lineHeight: 24 },
  label: { fontSize: 16, fontWeight: '700' },
  ratings: { flexDirection: 'row', gap: spacing.small, flexWrap: 'wrap' },
  star: { width: 48, height: 48, borderRadius: radii.small, alignItems: 'center', justifyContent: 'center' },
  starText: { fontSize: 18, fontWeight: '700' },
  input: { minHeight: 130, borderWidth: 1, borderRadius: radii.medium, padding: spacing.large, fontSize: 16 },
  error: { fontSize: 14, fontWeight: '700' },
});
