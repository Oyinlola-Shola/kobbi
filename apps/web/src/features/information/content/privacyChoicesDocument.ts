import type { LegalDocument } from "./legalDocumentTypes";

export const privacyChoicesDocument: LegalDocument = {
  title: "Your Privacy Choices",
  summary: "How to control the information Kobbi uses about you.",
  sections: [
    {
      identifier: "account-details",
      heading: "Your account details",
      paragraphs: ["You can review your name and email address on your account page."],
    },
    {
      identifier: "devices",
      heading: "Signed-in devices",
      paragraphs: ["You can see every browser and app signed in to your account, and sign out of any of them, from Account, then Security."],
    },
    {
      identifier: "marketing",
      heading: "Marketing messages",
      paragraphs: ["You can choose whether to receive marketing emails. Service messages about your orders will still be sent."],
    },
    {
      identifier: "personalisation",
      heading: "Personalised recommendations",
      paragraphs: ["Recommendations may use what you view and buy on Kobbi. You’ll be able to turn personalisation off in your account."],
    },
    {
      identifier: "requests",
      heading: "Access and deletion requests",
      paragraphs: [
        "You can ask for a copy of your information, or ask us to delete your account. Some financial records must be kept by law, even after an account is closed.",
      ],
    },
  ],
};
