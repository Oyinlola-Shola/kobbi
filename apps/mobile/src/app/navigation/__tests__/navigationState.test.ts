import { routeFromHref } from '../../routes/routeFromHref';
import { createInitialNavigationState, navigationReducer } from '../navigationState';

test('pushes, replaces, and pops routes on the active tab', () => {
  const initialState = createInitialNavigationState();
  const pushedState = navigationReducer(initialState, { type: 'push', route: { name: 'Store', storeSlug: 'adire-atelier' } });
  expect(pushedState.stacks.home.map(entry => entry.route.name)).toEqual(['Home', 'Store']);
  const replacedState = navigationReducer(pushedState, { type: 'replace', route: { name: 'SignIn' } });
  expect(replacedState.stacks.home.map(entry => entry.route.name)).toEqual(['Home', 'SignIn']);
  const poppedState = navigationReducer(replacedState, { type: 'pop' });
  expect(poppedState.stacks.home.map(entry => entry.route.name)).toEqual(['Home']);
  expect(navigationReducer(poppedState, { type: 'pop' })).toBe(poppedState);
});

test('switches to the tab that owns a root route', () => {
  const state = navigationReducer(createInitialNavigationState(), { type: 'push', route: { name: 'Cart' } });
  expect(state.activeTab).toBe('cart');
  expect(state.visitedTabs).toEqual(['home', 'cart']);
});

test('maps web links to mobile routes', () => {
  expect(routeFromHref('/')).toEqual({ name: 'Home' });
  expect(routeFromHref('/deals')).toEqual({ name: 'Deals' });
  expect(routeFromHref('/categories/home')).toEqual({ name: 'Category', categorySlug: 'home' });
  expect(routeFromHref('/stores/adire-atelier')).toEqual({ name: 'Store', storeSlug: 'adire-atelier' });
  expect(routeFromHref('/adire-atelier/black-gown')).toEqual({ name: 'Product', storeSlug: 'adire-atelier', productSlug: 'black-gown' });
  expect(routeFromHref('/seller/stores/adire-atelier/appearance')).toEqual({ name: 'Error', errorKind: 'notFound' });
});
