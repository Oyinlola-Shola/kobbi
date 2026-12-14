import { createContext, useContext, useEffect, useMemo, useReducer, useRef, type ReactNode } from 'react';
import { BackHandler } from 'react-native';
import type { KobbiRoute, TabName } from '../routes/routeDefinitions';
import { routeFromHref } from '../routes/routeFromHref';
import { createInitialNavigationState, navigationReducer, type NavigationState } from './navigationState';

export type KobbiNavigation = {
  navigate: (route: KobbiRoute) => void;
  replace: (route: KobbiRoute) => void;
  openHref: (href: string) => void;
  goBack: () => void;
  switchTab: (tabName: TabName) => void;
  popToRoot: (tabName: TabName) => void;
};

const NavigationActionsContext = createContext<KobbiNavigation | null>(null);
const NavigationStateContext = createContext<NavigationState | null>(null);
const StackScreenContext = createContext<{ isRootScreen: boolean; isTopScreen: boolean }>({ isRootScreen: true, isTopScreen: true });

export function KobbiNavigationProvider({ children }: { children: ReactNode }) {
  const [state, dispatch] = useReducer(navigationReducer, undefined, createInitialNavigationState);
  const stateReference = useRef(state);
  stateReference.current = state;

  const navigation = useMemo<KobbiNavigation>(
    () => ({
      navigate: route => dispatch({ type: 'push', route }),
      replace: route => dispatch({ type: 'replace', route }),
      openHref: href => dispatch({ type: 'push', route: routeFromHref(href) }),
      goBack: () => dispatch({ type: 'pop' }),
      switchTab: tabName => dispatch({ type: 'switchTab', tabName }),
      popToRoot: tabName => dispatch({ type: 'popToRoot', tabName }),
    }),
    [],
  );

  useEffect(() => {
    const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
      const currentState = stateReference.current;
      if (currentState.stacks[currentState.activeTab].length > 1) {
        navigation.goBack();
        return true;
      }
      if (currentState.activeTab !== 'home') {
        navigation.switchTab('home');
        return true;
      }
      return false;
    });
    return () => subscription.remove();
  }, [navigation]);

  return (
    <NavigationActionsContext.Provider value={navigation}>
      <NavigationStateContext.Provider value={state}>{children}</NavigationStateContext.Provider>
    </NavigationActionsContext.Provider>
  );
}

export function StackScreenProvider({ isRootScreen, isTopScreen = true, children }: { isRootScreen: boolean; isTopScreen?: boolean; children: ReactNode }) {
  const value = useMemo(() => ({ isRootScreen, isTopScreen }), [isRootScreen, isTopScreen]);
  return <StackScreenContext.Provider value={value}>{children}</StackScreenContext.Provider>;
}

export function useKobbiNavigation(): KobbiNavigation {
  const navigation = useContext(NavigationActionsContext);
  if (!navigation) {
    throw new Error('useKobbiNavigation must be used inside KobbiNavigationProvider.');
  }
  return navigation;
}

export function useNavigationState(): NavigationState {
  const state = useContext(NavigationStateContext);
  if (!state) {
    throw new Error('useNavigationState must be used inside KobbiNavigationProvider.');
  }
  return state;
}

export function useIsRootScreen(): boolean {
  return useContext(StackScreenContext).isRootScreen;
}

export function useIsTopScreen(): boolean {
  return useContext(StackScreenContext).isTopScreen;
}
