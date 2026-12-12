export type EscrowTimelineStage = {
  title: string;
  description: string;
};

export const escrowTimelineStages: EscrowTimelineStage[] = [
  { title: "Paid", description: "You pay at checkout. The payment provider confirms it with Kobbi." },
  { title: "Held in escrow", description: "Your money is held safely. The store can see it but can’t withdraw it." },
  { title: "Shipped", description: "The store sends your order and shares tracking when it has it." },
  { title: "Delivered", description: "The order arrives at your address." },
  { title: "You confirm receipt", description: "Check your items, then confirm in your orders." },
  { title: "Released to seller", description: "Only now is the payment released to the store." },
];
