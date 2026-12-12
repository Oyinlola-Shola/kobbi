import { ErrorScreen } from '../../components/shared/ErrorScreen';
import { AccountScreen } from '../../features/account/screens/AccountScreen';
import { OrdersScreen } from '../../features/account/screens/OrdersScreen';
import { SavedItemsScreen } from '../../features/account/screens/SavedItemsScreen';
import { CreateAccountScreen } from '../../features/authentication/screens/CreateAccountScreen';
import { SignInScreen } from '../../features/authentication/screens/SignInScreen';
import { CartScreen } from '../../features/carts/screens/CartScreen';
import { CategoryScreen } from '../../features/discovery/screens/CategoryScreen';
import { ExploreScreen } from '../../features/discovery/screens/ExploreScreen';
import { SearchScreen } from '../../features/discovery/screens/SearchScreen';
import { DealsScreen } from '../../features/marketplace/screens/DealsScreen';
import { HomeScreen } from '../../features/marketplace/screens/HomeScreen';
import { ProductScreen } from '../../features/products/screens/ProductScreen';
import { StoreAppearanceScreen } from '../../features/stores/screens/StoreAppearanceScreen';
import { StoreScreen } from '../../features/stores/screens/StoreScreen';
import type { KobbiRoute } from '../routes/routeDefinitions';

export function RouteScreen({ route }: { route: KobbiRoute }) {
  switch (route.name) {
    case 'Home':
      return <HomeScreen />;
    case 'Explore':
      return <ExploreScreen />;
    case 'Search':
      return <SearchScreen />;
    case 'Cart':
      return <CartScreen />;
    case 'Account':
      return <AccountScreen />;
    case 'Deals':
      return <DealsScreen />;
    case 'Category':
      return <CategoryScreen categorySlug={route.categorySlug} />;
    case 'Store':
      return <StoreScreen storeSlug={route.storeSlug} />;
    case 'Product':
      return <ProductScreen storeSlug={route.storeSlug} productSlug={route.productSlug} />;
    case 'SignIn':
      return <SignInScreen />;
    case 'CreateAccount':
      return <CreateAccountScreen />;
    case 'Orders':
      return <OrdersScreen />;
    case 'SavedItems':
      return <SavedItemsScreen />;
    case 'StoreAppearance':
      return <StoreAppearanceScreen storeSlug={route.storeSlug} />;
    case 'Error':
      return <ErrorScreen errorKind={route.errorKind} />;
  }
}
