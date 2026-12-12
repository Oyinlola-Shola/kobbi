import { createCartLineStore } from '../api/cartLineStore';

test('merges, updates, and removes cart lines and notifies subscribers', () => {
  const cartLineStore = createCartLineStore();
  const onChange = jest.fn();
  const unsubscribe = cartLineStore.subscribe(onChange);
  cartLineStore.addProduct('store/product', 1);
  cartLineStore.addProduct('store/product', 2);
  expect(cartLineStore.readCartLines()).toEqual([{ productIdentifier: 'store/product', quantity: 3 }]);
  cartLineStore.setQuantity('store/product', 0);
  expect(cartLineStore.readCartLines()).toEqual([]);
  cartLineStore.addProduct('store/other', 1);
  cartLineStore.removeProduct('store/other');
  expect(cartLineStore.readCartLines()).toEqual([]);
  expect(onChange).toHaveBeenCalledTimes(5);
  unsubscribe();
  cartLineStore.addProduct('store/product', 1);
  expect(onChange).toHaveBeenCalledTimes(5);
});
