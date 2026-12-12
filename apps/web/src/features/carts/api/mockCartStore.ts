import type { CartLineInput } from "@kobbi/api-contracts";

const mockCartStorageKey = "kobbi-mock-cart-lines";
const mockCartChangeEvent = "kobbi-mock-cart-change";
const emptyCart: CartLineInput[] = [];
let cachedSerializedCart: string | null = null;
let cachedCart: CartLineInput[] = emptyCart;

function readSerializedCart(): string {
  try {
    return window.localStorage.getItem(mockCartStorageKey) ?? "[]";
  } catch {
    return "[]";
  }
}

export function readMockCart(): CartLineInput[] {
  const serializedCart = readSerializedCart();
  if (serializedCart !== cachedSerializedCart) {
    cachedSerializedCart = serializedCart;
    cachedCart = JSON.parse(serializedCart) as CartLineInput[];
  }
  return cachedCart;
}

export function readMockCartOnServer(): CartLineInput[] {
  return emptyCart;
}

export function subscribeToMockCart(onChange: () => void): () => void {
  window.addEventListener(mockCartChangeEvent, onChange);
  window.addEventListener("storage", onChange);
  return () => {
    window.removeEventListener(mockCartChangeEvent, onChange);
    window.removeEventListener("storage", onChange);
  };
}

function writeMockCart(cartLines: CartLineInput[]): void {
  try {
    window.localStorage.setItem(mockCartStorageKey, JSON.stringify(cartLines.filter((line) => line.quantity > 0)));
  } catch {
    return;
  }
  window.dispatchEvent(new Event(mockCartChangeEvent));
}

export function addProductToMockCart(productIdentifier: string, quantity: number): void {
  const cartLines = readMockCart();
  const existingLine = cartLines.find((line) => line.productIdentifier === productIdentifier);
  writeMockCart(existingLine
    ? cartLines.map((line) => (line.productIdentifier === productIdentifier ? { ...line, quantity: line.quantity + quantity } : line))
    : [...cartLines, { productIdentifier, quantity }]);
}

export function setMockCartQuantity(productIdentifier: string, quantity: number): void {
  writeMockCart(readMockCart().map((line) => (line.productIdentifier === productIdentifier ? { ...line, quantity } : line)));
}
