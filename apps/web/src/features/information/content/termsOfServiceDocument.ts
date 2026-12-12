import type { LegalDocument } from "./legalDocumentTypes";

export const termsOfServiceDocument: LegalDocument = {
  title: "Terms of Service",
  summary: "The rules for using Kobbi as a buyer or as a store.",
  sections: [
    {
      identifier: "using-kobbi",
      heading: "Using Kobbi",
      paragraphs: [
        "Kobbi is a marketplace where independent stores sell products to buyers. By creating an account or using Kobbi, you agree to these terms.",
        "You must provide accurate account details and keep your password and authenticator codes private.",
      ],
    },
    {
      identifier: "buying",
      heading: "Buying from stores",
      paragraphs: [
        "When you buy a product, your contract of sale is with the store that sells it. Each checkout contains products from one store.",
        "Prices, delivery options, and return policies are set by each store and shown before you pay.",
      ],
    },
    {
      identifier: "escrow",
      heading: "Payments and escrow",
      paragraphs: [
        "Payments are processed by Kobbi’s payment partner and held in escrow until you confirm receipt of your order.",
        "Only confirm receipt once your order has arrived as described. After confirmation, the payment is released to the store.",
      ],
    },
    {
      identifier: "selling",
      heading: "Selling on Kobbi",
      paragraphs: [
        "Stores must describe products accurately, honour their stated policies, and ship orders promptly.",
        "Stores receive payments after buyers confirm receipt, minus the fees set by the platform. Payment processing fees are borne by the store.",
      ],
    },
    {
      identifier: "advertising",
      heading: "Sponsored content",
      paragraphs: ["Promoted products are always labelled “Sponsored”. Advertising does not change ratings or reviews."],
    },
    {
      identifier: "prohibited",
      heading: "Prohibited conduct",
      paragraphs: ["You may not misuse Kobbi, interfere with other users, attempt to access other stores’ data, or sell prohibited items."],
    },
    {
      identifier: "changes",
      heading: "Changes to these terms",
      paragraphs: ["We may update these terms. We’ll tell you about significant changes before they take effect."],
    },
  ],
};
