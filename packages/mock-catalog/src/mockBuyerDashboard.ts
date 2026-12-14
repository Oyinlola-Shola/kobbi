import type { BuyerDashboardSection, DashboardReadModel } from "@kobbi/api-contracts";
import { countMetric, dashboardCapabilities, dashboardEntry, moneyMetric } from "./dashboardFixtures";
import { buyerOrderProductIdentifiers } from "./constants";
import { withNamedOrderProduct } from "./orderFixtureItems";

const entries = [
  dashboardEntry("buyer-order-1", "KB-2048", "Loomed indigo throw", "Adire Atelier · Lagos", "in_transit", "On the way", "2026-12-11T10:20:00Z", "The seller handed this parcel to the carrier. Its delivery is expected within the next two days.", 4850000),
  dashboardEntry("buyer-order-2", "KB-2031", "Palm fibre market tote", "Nia Objects · Ibadan", "awaiting_receipt", "Confirm delivery", "2026-12-09T14:10:00Z", "The carrier marked this parcel delivered. Review the delivery before the escrow period ends.", 2750000),
  dashboardEntry("buyer-order-3", "KB-1986", "Hand-painted tea set", "Clay & Form · Abuja", "delivered", "Delivered", "2026-12-04T08:30:00Z", "This order is complete. Its delivery record remains available here.", 6200000),
].map((entry, index) => withNamedOrderProduct(entry, buyerOrderProductIdentifiers[index]));

const sections = [
  ["overview", "Overview"],
  ["orders", "Your orders"],
  ["tracking", "Delivery tracking"],
  ["activity", "Account activity"],
  ["messages", "Messages"],
] as const;

const accountActivity = [
  dashboardEntry("buyer-activity-1", "AC-1208", "Delivery status updated", "Order KB-2048 · carrier scan", "recorded", "Recorded", "2026-12-11T10:20:00Z", "The carrier recorded that the parcel was picked up."),
  dashboardEntry("buyer-activity-2", "AC-1196", "Order placed", "Order KB-2031 · Nia Objects", "recorded", "Recorded", "2026-12-09T14:10:00Z", "The store confirmed the order. The payment remains protected by escrow."),
  dashboardEntry("buyer-activity-3", "AC-1189", "Sign-in completed", "New browser · Lagos", "recorded", "Recorded", "2026-12-08T09:05:00Z", "A sample sign-in event for this demo account."),
];

const sectionContent: Record<BuyerDashboardSection, { heading: string; description: string; entries: typeof entries }> = {
  overview: { heading: "Your account, at a glance", description: "Follow orders from the store to your door.", entries },
  orders: { heading: "Your orders", description: "Every store order, with its current delivery status.", entries },
  tracking: { heading: "Delivery tracking", description: "Parcels currently moving or waiting for your confirmation.", entries: entries.slice(0, 2) },
  activity: { heading: "Account activity", description: "A read-only timeline of recent account and order events.", entries: accountActivity },
  messages: { heading: "Messages", description: "Talk to a store or the Kobbi support team. Sender names and roles are shown on each reply.", entries: [] },
};

export function readMockBuyerDashboard(section: BuyerDashboardSection): DashboardReadModel {
  const content = sectionContent[section];
  return {
    role: "buyer",
    section,
    heading: content.heading,
    description: content.description,
    dataMode: "demo",
    metrics: [
      countMetric("Open orders", 2, "Orders that are still moving or awaiting confirmation"),
      countMetric("Arriving soon", 1, "A delivery is currently in transit"),
      moneyMetric("Recent order value", entries.reduce((total, entry) => total + (entry.amount?.amountMinor ?? 0), 0), "Combined value of the sample orders shown"),
    ],
    entries: content.entries,
    capabilities: dashboardCapabilities(sections),
  };
}
