import { useCallback, useEffect, useRef, useState } from 'react';
import { Animated, StyleSheet } from 'react-native';
import { AnimatedStackScreen } from './AnimatedStackScreen';
import type { StackEntry } from './navigationState';
import { StackScreenProvider } from './NavigationContext';
import { RouteScreen } from './RouteScreen';

type StackNavigatorProperties = { entries: StackEntry[]; isActiveTab: boolean };

export function StackNavigator({ entries, isActiveTab }: StackNavigatorProperties) {
  const [leavingEntries, setLeavingEntries] = useState<StackEntry[]>([]);
  const previousEntriesReference = useRef(entries);
  const tabVisibility = useRef(new Animated.Value(isActiveTab ? 1 : 0)).current;

  useEffect(() => {
    tabVisibility.setValue(isActiveTab ? 0.4 : 0);
    if (isActiveTab) {
      const animation = Animated.timing(tabVisibility, { toValue: 1, duration: 180, useNativeDriver: true });
      animation.start();
      return () => animation.stop();
    }
  }, [isActiveTab, tabVisibility]);

  useEffect(() => {
    const removedEntries = previousEntriesReference.current.filter(previousEntry => !entries.some(entry => entry.key === previousEntry.key));
    previousEntriesReference.current = entries;
    if (removedEntries.length > 0) {
      setLeavingEntries(currentEntries => [...currentEntries, ...removedEntries]);
    }
  }, [entries]);

  const removeLeavingEntry = useCallback((entryKey: string) => {
    setLeavingEntries(currentEntries => currentEntries.filter(entry => entry.key !== entryKey));
  }, []);

  const topEntryKey = entries[entries.length - 1]?.key;
  const renderedEntries = [...entries, ...leavingEntries];

  return (
    <Animated.View style={[styles.stack, { opacity: tabVisibility }, !isActiveTab && styles.hiddenStack]} pointerEvents={isActiveTab ? 'auto' : 'none'}>
      {renderedEntries.map((entry, entryIndex) => (
        <LeavableStackScreen
          key={entry.key}
          entry={entry}
          isRoot={entryIndex === 0}
          isTopScreen={isActiveTab && entry.key === topEntryKey}
          isLeaving={leavingEntries.includes(entry)}
          onLeaveComplete={removeLeavingEntry}
        />
      ))}
    </Animated.View>
  );
}

type LeavableStackScreenProperties = {
  entry: StackEntry;
  isRoot: boolean;
  isTopScreen: boolean;
  isLeaving: boolean;
  onLeaveComplete: (entryKey: string) => void;
};

function LeavableStackScreen({ entry, isRoot, isTopScreen, isLeaving, onLeaveComplete }: LeavableStackScreenProperties) {
  const completeLeave = useCallback(() => onLeaveComplete(entry.key), [entry.key, onLeaveComplete]);
  return (
    <AnimatedStackScreen isRoot={isRoot} isTopScreen={isTopScreen} isLeaving={isLeaving} onLeaveComplete={completeLeave}>
      <StackScreenProvider isRootScreen={isRoot} isTopScreen={isTopScreen}>
        <RouteScreen route={entry.route} />
      </StackScreenProvider>
    </AnimatedStackScreen>
  );
}

const styles = StyleSheet.create({
  stack: { ...StyleSheet.absoluteFill },
  hiddenStack: { display: 'none' },
});
