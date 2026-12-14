import { ErrorScreen } from '../../components/shared/ErrorScreen';
import { AccountScreen } from '../../features/account/screens/AccountScreen';
import { OrdersScreen } from '../../features/account/screens/OrdersScreen';
import { OrderPreviewScreen } from '../../features/orders';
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
import { DashboardScreen } from '../../features/dashboard/screens/DashboardScreen';
import { AdministrationScreen } from '../../features/dashboard/screens/AdministrationScreen';
import { ActivityScreen } from '../../features/communication/screens/ActivityScreen';
import { ConversationsScreen } from '../../features/communication/screens/ConversationsScreen';
import { ConversationScreen } from '../../features/communication/screens/ConversationScreen';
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
    case 'OrderPreview':
      return <OrderPreviewScreen route={route} />;
    case 'SavedItems':
      return <SavedItemsScreen />;
    case 'StoreAppearance':
      return <StoreAppearanceScreen storeSlug={route.storeSlug} />;
    case 'BuyerDashboard':
      return <DashboardScreen initialRequest={{ role: 'buyer', section: 'overview' }} />;
    case 'SellerDashboard':
      return <DashboardScreen key={route.storeSlug} initialRequest={{ role: 'store', storeSlug: route.storeSlug, section: 'overview' }} />;
    case 'Administration':
      return <AdministrationScreen key={route.role} role={route.role} />;
    case 'Activity':
      return <ActivityScreen actor={route.actor} />;
    case 'Conversations':
      return <ConversationsScreen actor={route.actor} storeSlug={route.storeSlug} />;
    case 'Conversation':
      return <ConversationScreen key={`${route.actor}:${route.conversationId}`} actor={route.actor} conversationId={route.conversationId} storeSlug={route.storeSlug} />;
    case 'Error':
      return <ErrorScreen errorKind={route.errorKind} />;
  }
}
