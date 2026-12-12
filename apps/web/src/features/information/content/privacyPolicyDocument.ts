import type { LegalDocument } from "./legalDocumentTypes";

export const privacyPolicyDocument: LegalDocument = {
  title: "Privacy Policy",
  summary: "What information Kobbi collects, why, and the choices you have.",
  sections: [
    {
      identifier: "information-we-collect",
      heading: "Information we collect",
      paragraphs: [
        "Account details such as your name and email address, and the orders you place or receive.",
        "Technical information needed to keep your account secure, such as the browsers and apps signed in to your account.",
        "Kobbi does not store card numbers. Card details are entered on the payment provider’s side.",
      ],
    },
    {
      identifier: "how-we-use-information",
      heading: "How we use information",
      paragraphs: [
        "To run the marketplace: show products, process orders, hold payments in escrow, and release them to stores.",
        "To keep Kobbi safe: prevent fraud and abuse, and protect accounts.",
      ],
    },
    {
      identifier: "sharing",
      heading: "Sharing with stores and partners",
      paragraphs: [
        "When you buy from a store, it receives the details it needs to fulfil your order, such as your name and delivery address.",
        "We share payment information with our payment partner to process payments.",
      ],
    },
    {
      identifier: "retention",
      heading: "How long we keep information",
      paragraphs: ["We keep financial records as long as the law requires. Other information is kept only as long as it is needed."],
    },
    {
      identifier: "your-rights",
      heading: "Your rights",
      paragraphs: ["You can ask to access, correct, or delete your information. See Your Privacy Choices for how to make a request."],
    },
  ],
};
