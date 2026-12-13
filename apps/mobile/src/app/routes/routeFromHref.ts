import type { KobbiRoute } from './routeDefinitions';

const reservedFirstSegments = new Set(['categories', 'stores', 'deals', 'carts', 'seller', 'errors', 'account', 'administration', 'messages']);

export function routeFromHref(href: string): KobbiRoute {
  const segments = href.split('?')[0].split('/').filter(segment => segment !== '').map(decodeURIComponent);
  const [firstSegment, secondSegment] = segments;
  if (segments.length === 0) {
    return { name: 'Home' };
  }
  if (segments.length === 1 && firstSegment === 'deals') {
    return { name: 'Deals' };
  }
  if (segments.length === 1 && firstSegment === 'carts') {
    return { name: 'Cart' };
  }
  if (segments.length === 1 && firstSegment === 'account') {
    return { name: 'Account' };
  }
  if (segments.length === 2 && firstSegment === 'account') {
    if (secondSegment === 'dashboard') {
      return { name: 'BuyerDashboard' };
    }
    if (secondSegment === 'activity') {
      return { name: 'Activity' };
    }
  }
  if (segments.length === 1 && firstSegment === 'administration') {
    return { name: 'Administration', role: 'admin' };
  }
  if (segments.length === 2 && firstSegment === 'administration' && secondSegment === 'superadmin') {
    return { name: 'Administration', role: 'superadmin' };
  }
  if (segments.length === 4 && firstSegment === 'seller' && secondSegment === 'stores' && segments[3] === 'dashboard') {
    return { name: 'SellerDashboard', storeSlug: segments[2] };
  }
  if (segments.length === 1 && firstSegment === 'messages') {
    return { name: 'Conversations', actor: 'buyer' };
  }
  if (segments.length === 2 && firstSegment === 'categories') {
    return { name: 'Category', categorySlug: secondSegment };
  }
  if (segments.length === 2 && firstSegment === 'stores') {
    return { name: 'Store', storeSlug: secondSegment };
  }
  if (segments.length === 2 && !reservedFirstSegments.has(firstSegment)) {
    return { name: 'Product', storeSlug: firstSegment, productSlug: secondSegment };
  }
  return { name: 'Error', errorKind: 'notFound' };
}
