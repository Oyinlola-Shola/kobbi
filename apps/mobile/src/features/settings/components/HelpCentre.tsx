import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { ChevronIcon } from '../../../components/ui/icons/ActionIcons';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';

const questions = [
  { question: 'What is escrow?', answer: 'Payments are held in escrow until the buyer confirms receipt. Locked funds cannot be withdrawn by the store.' },
  { question: 'Can I check out from multiple stores?', answer: 'Each checkout contains products from one store. Products from different stores require separate checkouts.' },
  { question: 'When should I confirm receipt?', answer: 'Only confirm receipt after your order has arrived and you have checked the items.' },
  { question: 'What if an item is damaged or wrong?', answer: 'Do not confirm receipt until the issue is resolved. Contact the store about the problem.' },
  { question: 'Where are my orders and saved items?', answer: 'Open Account and select Orders or Saved items. These screens currently show empty states.' },
];

export function HelpCentre() {
  const { colors } = useKobbiTheme();
  const [expanded, setExpanded] = useState<string | null>(null);
  return (
    <View style={styles.list}>
      <Text style={[styles.intro, { color: colors.mutedText }]}>Find answers to common questions about shopping on Kobbi.</Text>
      {questions.map(({ question, answer }) => {
        const isExpanded = expanded === question;
        return (
          <View key={question} style={[styles.card, { backgroundColor: colors.surface }]}>
            <Pressable accessibilityRole="button" accessibilityLabel={question} accessibilityState={{ expanded: isExpanded }}
              onPress={() => setExpanded(isExpanded ? null : question)} style={styles.question}>
              <Text style={[styles.questionText, { color: colors.text }]}>{question}</Text>
              <ChevronIcon direction={isExpanded ? 'up' : 'down'} color={colors.mutedText} size={16} />
            </Pressable>
            {isExpanded ? <Text style={[styles.answer, { color: colors.mutedText }]}>{answer}</Text> : null}
          </View>
        );
      })}
      <Text style={[styles.intro, { color: colors.mutedText }]}>Support messaging is not available in the app yet.</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: spacing.small },
  intro: { fontSize: 14, lineHeight: 21, marginBottom: spacing.small },
  card: { borderRadius: radii.medium, paddingHorizontal: spacing.large },
  question: { minHeight: 60, flexDirection: 'row', alignItems: 'center', gap: spacing.medium },
  questionText: { flex: 1, fontSize: 15, fontWeight: '700' },
  answer: { fontSize: 14, lineHeight: 21, paddingBottom: spacing.large },
});
