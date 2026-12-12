import type { CartLineInput } from '@kobbi/api-contracts';

export type CartLineStore = {
  subscribe: (onChange: () => void) => () => void;
  readCartLines: () => CartLineInput[];
  addProduct: (productIdentifier: string, quantity: number) => void;
  setQuantity: (productIdentifier: string, quantity: number) => void;
  removeProduct: (productIdentifier: string) => void;
  removeStoreProducts: (productIdentifiers: string[]) => void;
};

export function createCartLineStore(initialCartLines: CartLineInput[] = []): CartLineStore {
  let cartLines = initialCartLines;
  const listeners = new Set<() => void>();

  function writeCartLines(nextCartLines: CartLineInput[]) {
    cartLines = nextCartLines.filter(line => line.quantity > 0);
    listeners.forEach(listener => listener());
  }

  return {
    subscribe: onChange => {
      listeners.add(onChange);
      return () => listeners.delete(onChange);
    },
    readCartLines: () => cartLines,
    addProduct: (productIdentifier, quantity) => {
      const existingLine = cartLines.find(line => line.productIdentifier === productIdentifier);
      writeCartLines(
        existingLine
          ? cartLines.map(line => (line.productIdentifier === productIdentifier ? { ...line, quantity: line.quantity + quantity } : line))
          : [...cartLines, { productIdentifier, quantity }],
      );
    },
    setQuantity: (productIdentifier, quantity) => {
      writeCartLines(cartLines.map(line => (line.productIdentifier === productIdentifier ? { ...line, quantity } : line)));
    },
    removeProduct: productIdentifier => {
      writeCartLines(cartLines.filter(line => line.productIdentifier !== productIdentifier));
    },
    removeStoreProducts: productIdentifiers => {
      writeCartLines(cartLines.filter(line => !productIdentifiers.includes(line.productIdentifier)));
    },
  };
}
