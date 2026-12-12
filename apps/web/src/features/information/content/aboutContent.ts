import type { InformationCard } from "../components/InformationBlocks";

export const kobbiDifferenceCards: InformationCard[] = [
  { title: "Independent stores", body: "Every product on Kobbi is sold by an independent store. You always see which store you’re buying from." },
  { title: "One account", body: "Use one Kobbi account to buy from any store, and to run your own store when you’re ready to sell." },
  { title: "Paid on delivery", body: "Your payment is held in escrow and released to the store only after you confirm your order arrived." },
  { title: "One store per checkout", body: "Each checkout is with a single store, so delivery, receipts, and support stay simple and clear." },
  { title: "Clear sponsored labels", body: "When a store pays to promote a product, it is always marked “Sponsored”. Organic results stay separate." },
  { title: "Built for Nigeria", body: "Prices are shown in naira, and payments are handled by Kobbi’s payment partner." },
];

export const trustCards: InformationCard[] = [
  { title: "Escrow on every order", body: "Payments are held until you confirm delivery, so a store is paid only for orders that arrive." },
  { title: "Verified payments", body: "Kobbi updates an order only after the payment provider confirms the payment. A browser redirect alone never counts." },
  { title: "Separate store data", body: "Each store can only see and manage its own products, orders, and customers." },
  { title: "Secure accounts", body: "Strong passwords, optional authenticator codes, and a list of signed-in devices you can sign out of at any time." },
  { title: "Honest promotion", body: "Sponsored placements are always labelled, and paying for ads never changes a store’s ratings." },
  { title: "Help when you need it", body: "If something goes wrong with an order, contact the store first, then reach out to Kobbi support." },
];

export const escrowExplanationCards: InformationCard[] = [
  { title: "Why escrow?", body: "Buying from a store you haven’t used before takes trust. Escrow means neither side has to go first blindly." },
  { title: "What stores see", body: "Stores see the payment as locked funds. Locked funds can’t be withdrawn until the order is released." },
  { title: "If there’s a problem", body: "Don’t confirm receipt. Contact the store from your orders page, and Kobbi support can step in if you can’t agree." },
];
