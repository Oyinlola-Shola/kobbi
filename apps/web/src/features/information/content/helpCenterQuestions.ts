export type HelpCenterTopic = "Escrow and payments" | "Delivery and receipt" | "Returns" | "Selling on Kobbi" | "Your account";

export type HelpCenterQuestion = {
  identifier: string;
  topic: HelpCenterTopic;
  question: string;
  answer: string;
};

export const helpCenterTopics: HelpCenterTopic[] = ["Escrow and payments", "Delivery and receipt", "Returns", "Selling on Kobbi", "Your account"];

export const helpCenterQuestions: HelpCenterQuestion[] = [
  {
    identifier: "what-is-escrow",
    topic: "Escrow and payments",
    question: "What is escrow and how does it protect me?",
    answer: "When you pay, Kobbi holds your money in escrow. The store can see the payment but can’t withdraw it. It’s released to the store only after you confirm your order arrived.",
  },
  {
    identifier: "when-is-seller-paid",
    topic: "Escrow and payments",
    question: "When does the store get paid?",
    answer: "After you confirm receipt in your orders. Until then, the payment stays locked in escrow.",
  },
  {
    identifier: "multiple-stores",
    topic: "Escrow and payments",
    question: "Why can’t I check out from two stores at once?",
    answer: "Each checkout is with one store, so each order has one escrow, one delivery, and one receipt. Your cart keeps a separate checkout for every store.",
  },
  {
    identifier: "confirm-receipt",
    topic: "Delivery and receipt",
    question: "How do I confirm I received my order?",
    answer: "Open Orders, choose the order, check your items, and select “Confirm receipt”. Only confirm once everything has arrived as described.",
  },
  {
    identifier: "order-not-arrived",
    topic: "Delivery and receipt",
    question: "My order hasn’t arrived. What should I do?",
    answer: "Check the tracking details in your orders, then contact the store. Don’t confirm receipt until it arrives. If you can’t resolve it with the store, contact Kobbi support.",
  },
  {
    identifier: "delivery-times",
    topic: "Delivery and receipt",
    question: "How long does delivery take?",
    answer: "Each store sets its own delivery options and times. You’ll see them on the product page under Delivery & Returns, and at checkout.",
  },
  {
    identifier: "return-policy",
    topic: "Returns",
    question: "Can I return an item?",
    answer: "Return policies are set by each store and shown on the product page under Delivery & Returns. Contact the store from your orders to start a return.",
  },
  {
    identifier: "wrong-item",
    topic: "Returns",
    question: "I received the wrong or a damaged item.",
    answer: "Don’t confirm receipt. Contact the store with photos of the problem. If you can’t agree on a fix, Kobbi support can review the order while the payment stays in escrow.",
  },
  {
    identifier: "open-store",
    topic: "Selling on Kobbi",
    question: "How do I set up a store?",
    answer: "Create a Kobbi account, then open a store from the seller section. Add your store details and payout account, choose a storefront template, and list your products.",
  },
  {
    identifier: "seller-withdrawals",
    topic: "Selling on Kobbi",
    question: "When can I withdraw my earnings?",
    answer: "Money from an order becomes withdrawable after the buyer confirms receipt. Locked funds from orders still in progress can’t be withdrawn.",
  },
  {
    identifier: "seller-fees",
    topic: "Selling on Kobbi",
    question: "What fees do stores pay?",
    answer: "Fees are set by the platform and shown in your seller dashboard. See the seller fees page for the kinds of fees that apply.",
  },
  {
    identifier: "reset-password",
    topic: "Your account",
    question: "I forgot my password.",
    answer: "Go to Sign in, enter your email, and choose “Forgot password?”. We’ll email you a reset link that works for 60 minutes.",
  },
  {
    identifier: "sign-out-devices",
    topic: "Your account",
    question: "How do I sign out of other devices?",
    answer: "Go to Account, then Security, then Signed-in devices, and sign out of any device you don’t recognise.",
  },
];
