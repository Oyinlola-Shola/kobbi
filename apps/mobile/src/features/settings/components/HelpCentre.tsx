import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { ChevronIcon } from '../../../components/ui/icons/ActionIcons';
import { radii, spacing } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { helpCentreQuestions } from '../../../constants';

export function HelpCentre() {
  const { colors } = useKobbiTheme();
  const [expanded, setExpanded] = useState<string | null>(null);
  return (
    <View style={styles.list}>
      <Text style={[styles.intro, { color: colors.mutedText }]}>Find answers to common questions about shopping on Kobbi.</Text>
      {helpCentreQuestions.map(({ question, answer }) => {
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
