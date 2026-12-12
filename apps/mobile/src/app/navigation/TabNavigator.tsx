import { StyleSheet, View } from 'react-native';
import { tabNames } from '../routes/routeDefinitions';
import { BottomTabBar } from './BottomTabBar';
import { useNavigationState } from './NavigationContext';
import { StackNavigator } from './StackNavigator';

export function TabNavigator() {
  const state = useNavigationState();
  return (
    <View style={styles.container}>
      <View style={styles.stacks}>
        {tabNames
          .filter(tabName => state.visitedTabs.includes(tabName))
          .map(tabName => (
            <StackNavigator key={tabName} entries={state.stacks[tabName]} isActiveTab={state.activeTab === tabName} />
          ))}
      </View>
      <BottomTabBar />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  stacks: { flex: 1 },
});
