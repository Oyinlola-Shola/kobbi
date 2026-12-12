import type { KobbiRoute } from './routeDefinitions';

const reservedFirstSegments = new Set(['categories', 'stores', 'deals', 'carts', 'seller', 'errors']);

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
