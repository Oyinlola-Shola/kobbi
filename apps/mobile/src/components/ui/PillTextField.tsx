import { useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View, type TextInputProps } from 'react-native';
import { radii } from '../../styles/designTokens';
import { useKobbiTheme } from '../../styles/useKobbiTheme';
import { CrossIcon } from './icons/ActionIcons';

type PillTextFieldProperties = Omit<TextInputProps, 'style' | 'onChangeText' | 'value'> & {
  label: string;
  value: string;
  onChangeText: (text: string) => void;
  errorMessage?: string | null;
};

export function PillTextField({ label, value, onChangeText, errorMessage, ...textInputProperties }: PillTextFieldProperties) {
  const { colors } = useKobbiTheme();
  const [isFocused, setIsFocused] = useState(false);
  const borderColor = errorMessage ? colors.danger : isFocused ? colors.text : colors.border;
  return (
    <View style={styles.wrapper}>
      <View style={[styles.field, { backgroundColor: colors.surfaceMuted, borderColor }]}>
        <TextInput
          {...textInputProperties}
          accessibilityLabel={label}
          placeholder={textInputProperties.placeholder ?? label}
          placeholderTextColor={colors.subtleText}
          value={value}
          onChangeText={onChangeText}
          onFocus={() => setIsFocused(true)}
          onBlur={() => setIsFocused(false)}
          style={[styles.input, { color: colors.text }]}
        />
        {value.length > 0 && !textInputProperties.secureTextEntry ? (
          <Pressable accessibilityRole="button" accessibilityLabel={`Clear ${label.toLowerCase()}`} hitSlop={12} onPress={() => onChangeText('')} style={[styles.clear, { backgroundColor: colors.subtleText }]}>
            <CrossIcon color={colors.surface} size={12} />
          </Pressable>
        ) : null}
      </View>
      {errorMessage ? (
        <Text accessibilityLiveRegion="polite" style={[styles.error, { color: colors.danger }]}>
          {errorMessage}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: { gap: 6 },
  field: { flexDirection: 'row', alignItems: 'center', minHeight: 58, borderRadius: radii.pill, borderWidth: 1.5, paddingHorizontal: 22 },
  input: { flex: 1, fontSize: 17, paddingVertical: 14 },
  clear: { width: 22, height: 22, borderRadius: 11, alignItems: 'center', justifyContent: 'center' },
  error: { fontSize: 13, fontWeight: '500', paddingHorizontal: 20 },
});
