export type MockCartLine = { productSlug: string; quantity: number };

const mockCartStorageKey = "kobbi-mock-cart";
const mockCartChangeEvent = "kobbi-mock-cart-change";
const emptyCart: MockCartLine[] = [];
let cachedSerializedCart: string | null = null;
let cachedCart: MockCartLine[] = emptyCart;

function readSerializedCart(): string {
  try {
    return window.localStorage.getItem(mockCartStorageKey) ?? "[]";
  } catch {
    return "[]";
  }
}

export function readMockCart(): MockCartLine[] {
  const serializedCart = readSerializedCart();
  if (serializedCart !== cachedSerializedCart) {
    cachedSerializedCart = serializedCart;
    cachedCart = JSON.parse(serializedCart) as MockCartLine[];
  }
  return cachedCart;
}

export function readMockCartOnServer(): MockCartLine[] {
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

function writeMockCart(cartLines: MockCartLine[]): void {
  try {
    window.localStorage.setItem(mockCartStorageKey, JSON.stringify(cartLines.filter((line) => line.quantity > 0)));
  } catch {
    return;
  }
  window.dispatchEvent(new Event(mockCartChangeEvent));
}

export function addProductToMockCart(productSlug: string, quantity: number): void {
  const cartLines = readMockCart();
  const existingLine = cartLines.find((line) => line.productSlug === productSlug);
  writeMockCart(existingLine
    ? cartLines.map((line) => (line.productSlug === productSlug ? { ...line, quantity: line.quantity + quantity } : line))
    : [...cartLines, { productSlug, quantity }]);
}

export function setMockCartQuantity(productSlug: string, quantity: number): void {
  writeMockCart(readMockCart().map((line) => (line.productSlug === productSlug ? { ...line, quantity } : line)));
}
