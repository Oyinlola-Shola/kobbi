export type AccountSection = {
  identifier: "profile" | "addresses" | "security" | "saved" | "orders";
  title: string;
  description: string;
  links: { label: string; href: string }[];
};

export const accountSections: AccountSection[] = [
  { identifier: "profile", title: "Profile", description: "Your name and the email you sign in with.", links: [] },
  {
    identifier: "addresses",
    title: "Addresses",
    description: "Delivery addresses you save at checkout will appear here, so stores know where to send your orders.",
    links: [],
  },
  {
    identifier: "security",
    title: "Security",
    description: "See where you’re signed in and sign out of devices you don’t recognise.",
    links: [
      { label: "Signed-in devices", href: "/account/devices" },
      { label: "Reset your password", href: "/forgot-password" },
    ],
  },
  { identifier: "saved", title: "Saved items", description: "Products you save while you browse.", links: [{ label: "View saved items", href: "/saved" }] },
  { identifier: "orders", title: "Orders", description: "Track deliveries and confirm receipt so stores get paid.", links: [{ label: "View orders", href: "/orders" }] },
];
