import type { InformationCard } from "../components/InformationBlocks";

export const sellerBenefitCards: InformationCard[] = [
  { title: "Your own storefront", body: "Choose a store template and accent colour, add collections, and share your store link anywhere." },
  { title: "Buyers who trust you", body: "Escrow gives new customers the confidence to buy from a store they’ve just discovered." },
  { title: "Discovery built in", body: "Your products can appear in search, categories, and curated shelves across the marketplace." },
  { title: "Clear balances", body: "See locked and withdrawable money separately, so you always know what you can withdraw." },
  { title: "Run it as a team", body: "Invite team members and give each person only the permissions they need." },
  { title: "Grow with ads", body: "Promote products in sponsored placements when you want extra reach. Every ad is clearly labelled." },
];

export const sellerOnboardingSteps: InformationCard[] = [
  { title: "Create your account", body: "Sign up with your email. The same account works for buying and selling." },
  { title: "Set up your store", body: "Add your store name, logo, and payout details, then choose how your storefront looks." },
  { title: "List your products", body: "Add photos, prices, variants, and stock. Buyers can find them straight away." },
  { title: "Ship and get paid", body: "Ship each order. When the buyer confirms receipt, the payment becomes withdrawable." },
];

export type SellerFeeExample = {
  feeName: string;
  whenItApplies: string;
  exampleRate: string;
};

export const sellerFeeExamples: SellerFeeExample[] = [
  { feeName: "Marketplace commission", whenItApplies: "Taken from each completed order when the payment is released.", exampleRate: "Example: a percentage of the order total" },
  { feeName: "Payment processing", whenItApplies: "Charged by the payment provider for each successful payment.", exampleRate: "Example: set by the payment provider" },
  { feeName: "Withdrawals", whenItApplies: "When you move withdrawable money to your bank account.", exampleRate: "Example: a fixed amount per withdrawal" },
  { feeName: "Sponsored placements", whenItApplies: "Only if you choose to run an advertising campaign.", exampleRate: "Example: your campaign budget" },
  { feeName: "Opening a store", whenItApplies: "Creating your store and listing products.", exampleRate: "Example: no charge" },
];

export const advertisingSteps: InformationCard[] = [
  { title: "Choose products", body: "Pick the products you want more buyers to see." },
  { title: "Set a budget", body: "Decide how much to spend and for how long. Campaigns are reviewed before they go live." },
  { title: "Appear in sponsored spots", body: "Your products can show in sponsored shelves and search results, always marked “Sponsored”." },
  { title: "Track results", body: "See how each campaign performs in your seller dashboard." },
];

export const advertisingPrinciples: InformationCard[] = [
  { title: "Always labelled", body: "Every sponsored product carries a visible “Sponsored” label, so buyers know what’s promoted." },
  { title: "Organic stays organic", body: "Ads don’t change your store rating, reviews, or position in organic results." },
  { title: "Reviewed placements", body: "Campaigns are checked against Kobbi’s advertising rules before they run." },
];
