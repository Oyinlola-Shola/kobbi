export type TabName = 'home' | 'explore' | 'search' | 'cart' | 'account';

export type ErrorKind = 'offline' | 'serverError' | 'notFound';

export type KobbiRoute =
  | { name: 'Home' }
  | { name: 'Explore' }
  | { name: 'Search' }
  | { name: 'Cart' }
  | { name: 'Account' }
  | { name: 'Deals' }
  | { name: 'Category'; categorySlug: string }
  | { name: 'Store'; storeSlug: string }
  | { name: 'Product'; storeSlug: string; productSlug: string }
  | { name: 'SignIn' }
  | { name: 'CreateAccount' }
  | { name: 'Orders' }
  | { name: 'OrderPreview'; role: 'buyer'; orderId: string }
  | { name: 'OrderPreview'; role: 'store'; storeSlug: string; orderId: string }
  | { name: 'SavedItems' }
  | { name: 'StoreAppearance'; storeSlug: string }
  | { name: 'BuyerDashboard' }
  | { name: 'SellerDashboard'; storeSlug: string }
  | { name: 'Administration'; role: 'admin' | 'superadmin' }
  | { name: 'Activity'; actor?: 'buyer' | 'store' | 'admin' | 'superadmin' }
  | { name: 'Conversations'; actor: 'buyer' | 'store' | 'admin' | 'superadmin'; storeSlug?: string }
  | { name: 'Conversation'; actor: 'buyer' | 'store' | 'admin' | 'superadmin'; storeSlug?: string; conversationId: string }
  | { name: 'Error'; errorKind: ErrorKind };

export type KobbiRouteName = KobbiRoute['name'];

export const tabRootRoutes: Record<TabName, KobbiRoute> = {
  home: { name: 'Home' },
  explore: { name: 'Explore' },
  search: { name: 'Search' },
  cart: { name: 'Cart' },
  account: { name: 'Account' },
};

export const tabNames: TabName[] = ['home', 'explore', 'search', 'cart', 'account'];
export const visibleTabNames = ['home', 'explore', 'account'] as const satisfies readonly TabName[];

export const tabLabels: Record<TabName, string> = {
  home: 'Home',
  explore: 'Explore',
  search: 'Search',
  cart: 'Cart',
  account: 'Account',
};

export function findTabForRootRoute(route: KobbiRoute): TabName | null {
  return tabNames.find(tabName => tabRootRoutes[tabName].name === route.name) ?? null;
}
