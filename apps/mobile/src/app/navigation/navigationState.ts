import { findTabForRootRoute, tabNames, tabRootRoutes, type KobbiRoute, type TabName } from '../routes/routeDefinitions';

export type StackEntry = { key: string; route: KobbiRoute };

export type NavigationState = {
  activeTab: TabName;
  visitedTabs: TabName[];
  stacks: Record<TabName, StackEntry[]>;
  nextEntryNumber: number;
};

export type NavigationAction =
  | { type: 'push'; route: KobbiRoute }
  | { type: 'pop' }
  | { type: 'replace'; route: KobbiRoute }
  | { type: 'switchTab'; tabName: TabName }
  | { type: 'popToRoot'; tabName: TabName };

export function createInitialNavigationState(): NavigationState {
  const stacks = Object.fromEntries(
    tabNames.map(tabName => [tabName, [{ key: `${tabName}-root`, route: tabRootRoutes[tabName] }]]),
  ) as Record<TabName, StackEntry[]>;
  return { activeTab: 'home', visitedTabs: ['home'], stacks, nextEntryNumber: 1 };
}

function activateTab(state: NavigationState, tabName: TabName): NavigationState {
  const visitedTabs = state.visitedTabs.includes(tabName) ? state.visitedTabs : [...state.visitedTabs, tabName];
  return { ...state, activeTab: tabName, visitedTabs };
}

function pushRoute(state: NavigationState, route: KobbiRoute): NavigationState {
  const rootTab = findTabForRootRoute(route);
  if (rootTab) {
    return popToRoot(activateTab(state, rootTab), rootTab);
  }
  const entry: StackEntry = { key: `entry-${state.nextEntryNumber}`, route };
  const activeStack = state.stacks[state.activeTab];
  return {
    ...state,
    stacks: { ...state.stacks, [state.activeTab]: [...activeStack, entry] },
    nextEntryNumber: state.nextEntryNumber + 1,
  };
}

function popToRoot(state: NavigationState, tabName: TabName): NavigationState {
  return { ...state, stacks: { ...state.stacks, [tabName]: state.stacks[tabName].slice(0, 1) } };
}

function popRoute(state: NavigationState): NavigationState {
  const activeStack = state.stacks[state.activeTab];
  if (activeStack.length <= 1) {
    return state;
  }
  return { ...state, stacks: { ...state.stacks, [state.activeTab]: activeStack.slice(0, -1) } };
}

function replaceRoute(state: NavigationState, route: KobbiRoute): NavigationState {
  const activeStack = state.stacks[state.activeTab];
  if (activeStack.length <= 1) {
    return pushRoute(state, route);
  }
  const entry: StackEntry = { key: `entry-${state.nextEntryNumber}`, route };
  return {
    ...state,
    stacks: { ...state.stacks, [state.activeTab]: [...activeStack.slice(0, -1), entry] },
    nextEntryNumber: state.nextEntryNumber + 1,
  };
}

export function navigationReducer(state: NavigationState, action: NavigationAction): NavigationState {
  switch (action.type) {
    case 'push':
      return pushRoute(state, action.route);
    case 'pop':
      return popRoute(state);
    case 'replace':
      return replaceRoute(state, action.route);
    case 'switchTab':
      return activateTab(state, action.tabName);
    case 'popToRoot':
      return popToRoot(state, action.tabName);
  }
}
