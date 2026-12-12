import { createContext, useCallback, useContext, useEffect, useMemo, useReducer, type ReactNode } from 'react';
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
  canGoBack: boolean;
};

type NavigationContextValue = { navigation: KobbiNavigation; state: NavigationState };

const NavigationContext = createContext<NavigationContextValue | null>(null);

export function KobbiNavigationProvider({ children }: { children: ReactNode }) {
  const [state, dispatch] = useReducer(navigationReducer, undefined, createInitialNavigationState);
  const canGoBack = state.stacks[state.activeTab].length > 1;
  const navigate = useCallback((route: KobbiRoute) => dispatch({ type: 'push', route }), []);
  const replace = useCallback((route: KobbiRoute) => dispatch({ type: 'replace', route }), []);
  const goBack = useCallback(() => dispatch({ type: 'pop' }), []);
  const switchTab = useCallback((tabName: TabName) => dispatch({ type: 'switchTab', tabName }), []);
  const popToRoot = useCallback((tabName: TabName) => dispatch({ type: 'popToRoot', tabName }), []);
  const openHref = useCallback((href: string) => navigate(routeFromHref(href)), [navigate]);

  useEffect(() => {
    const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
      if (canGoBack) {
        goBack();
        return true;
      }
      if (state.activeTab !== 'home') {
        switchTab('home');
        return true;
      }
      return false;
    });
    return () => subscription.remove();
  }, [canGoBack, goBack, switchTab, state.activeTab]);

  const value = useMemo(
    () => ({ navigation: { navigate, replace, openHref, goBack, switchTab, popToRoot, canGoBack }, state }),
    [navigate, replace, openHref, goBack, switchTab, popToRoot, canGoBack, state],
  );
  return <NavigationContext.Provider value={value}>{children}</NavigationContext.Provider>;
}

function useNavigationContext(): NavigationContextValue {
  const value = useContext(NavigationContext);
  if (!value) {
    throw new Error('useKobbiNavigation must be used inside KobbiNavigationProvider.');
  }
  return value;
}

export function useKobbiNavigation(): KobbiNavigation {
  return useNavigationContext().navigation;
}

export function useNavigationState(): NavigationState {
  return useNavigationContext().state;
}
