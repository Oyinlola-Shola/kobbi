import type { DashboardEntry, DashboardReadModel, StoreDashboardSection } from "@kobbi/api-contracts";
import { findMockStore } from "./storeQueries";
import { mockSignedInSellerStoreSlugs } from "./constants";
import { countMetric, dashboardCapabilities, dashboardEntry, moneyMetric } from "./dashboardFixtures";
import { MockDashboardAccessError } from "./errors";
import { listMockProductsForStore } from "./products";
import { withOrderProduct } from "./orderFixtureItems";

export { MockDashboardAccessError } from "./errors";

const sections = [
  ["overview", "Overview"],
  ["orders", "Orders"],
  ["catalog", "Catalog"],
  ["finance", "Finance"],
  ["team", "Team"],
  ["appearance", "Appearance"],
  ["messages", "Messages"],
] as const;

function createStoreEntries(storeName: string): Record<StoreDashboardSection, DashboardEntry[]> {
  return {
    overview: [
      dashboardEntry("store-order-1", "SO-7312", "Indigo table runner", "Buyer order · 2 items", "ready_to_ship", "Ready to ship", "2026-12-12T09:00:00Z", "Payment is verified. This demo row is read-only and does not create a shipment.", 8900000),
      dashboardEntry("store-product-1", "PR-028", `${storeName} signature wrap`, "Catalog item · 8 available", "published", "Published", "2026-12-10T12:15:00Z", "This item is visible in the demo storefront catalog."),
      dashboardEntry("store-finance-1", "TX-4401", "Escrow release", "Buyer confirmed receipt", "released", "Released", "2026-12-08T16:45:00Z", "The sample ledger entry records a completed escrow release.", 4850000),
    ],
    orders: [
      dashboardEntry("store-order-1", "SO-7312", "Indigo table runner", "Buyer order · 2 items", "ready_to_ship", "Ready to ship", "2026-12-12T09:00:00Z", "Payment is verified. This demo row is read-only and does not create a shipment.", 8900000),
      dashboardEntry("store-order-2", "SO-7288", "Dyed cotton cushion covers", "Buyer order · 1 item", "in_transit", "In transit", "2026-12-10T11:40:00Z", "The delivery carrier has the parcel. The buyer's payment remains protected by escrow.", 3650000),
      dashboardEntry("store-order-3", "SO-7210", "Handwoven beach bag", "Buyer order · 1 item", "delivered", "Delivered", "2026-12-06T15:25:00Z", "The buyer confirmed receipt and escrow is complete.", 5400000),
    ],
    catalog: [
      dashboardEntry("store-product-1", "PR-028", `${storeName} signature wrap`, "8 available", "published", "Published", "2026-12-10T12:15:00Z", "This listing is visible in the demo storefront catalog."),
      dashboardEntry("store-product-2", "PR-034", "Indigo table runner", "3 available", "published", "Published", "2026-12-07T10:05:00Z", "This listing is visible in the demo storefront catalog."),
      dashboardEntry("store-product-3", "PR-041", "Pattern study no. 4", "Draft preview", "draft", "Draft", "2026-12-05T13:20:00Z", "This demo preview is not published to buyers."),
    ],
    finance: [
      dashboardEntry("store-finance-1", "TX-4401", "Escrow release", "SO-7210 · buyer confirmed receipt", "released", "Released", "2026-12-08T16:45:00Z", "This immutable sample ledger entry records a completed escrow release.", 4850000),
      dashboardEntry("store-finance-2", "TX-4392", "Funds held in escrow", "SO-7288 · delivery in progress", "held", "Held in escrow", "2026-12-07T09:20:00Z", "Funds remain locked while delivery is in progress. This dashboard cannot initiate a withdrawal.", 3650000),
    ],
    team: [
      dashboardEntry("store-member-1", "MB-010", "Store owner", "Full store access", "active", "Active", "2026-12-01T10:00:00Z", "This sample role can manage store settings and review orders."),
      dashboardEntry("store-member-2", "MB-012", "Catalog assistant", "Catalog access", "active", "Active", "2026-11-28T14:30:00Z", "This sample role can review catalog items. No team changes are available in this demo."),
    ],
    appearance: [
      dashboardEntry("store-appearance-1", "AP-001", "Storefront look", "Theme and layout", "ready", "Ready to edit", "2026-12-02T08:00:00Z", "Open the appearance editor to preview and save this demo store's visual settings."),
    ],
    messages: [],
  };
}

const sectionContent: Record<StoreDashboardSection, { heading: string; description: string }> = {
  overview: { heading: "Your store, at a glance", description: "A quick read on orders, catalog activity and protected funds." },
  orders: { heading: "Orders", description: "Review delivery progress and the current order state." },
  catalog: { heading: "Catalog", description: "See published and draft items in this demo store." },
  finance: { heading: "Finance", description: "Read ledger activity and escrow status. No funds can be moved here." },
  team: { heading: "Team", description: "Review sample store roles and access levels." },
  appearance: { heading: "Store appearance", description: "Preview the existing appearance editor for this demo store." },
  messages: { heading: "Messages", description: "Talk to buyers and the Kobbi support team. Sender names and roles are shown on each reply." },
};

export function readMockStoreDashboard(storeSlug: string, section: StoreDashboardSection): DashboardReadModel {
  if (!mockSignedInSellerStoreSlugs.includes(storeSlug)) {
    throw new MockDashboardAccessError(403);
  }
  const store = findMockStore(storeSlug);
  if (!store) {
    throw new MockDashboardAccessError(404);
  }
  const content = sectionContent[section];
  const products = listMockProductsForStore(storeSlug);
  const orderEntries = createStoreEntries(store.name).orders.map((entry, index) => withOrderProduct(entry, products[index]));
  const entries = createStoreEntries(store.name)[section].map((entry, index) =>
    entry.id.startsWith("store-order-") ? withOrderProduct(entry, products[index]) : entry);
  return {
    role: "store",
    section,
    heading: content.heading,
    description: content.description,
    dataMode: "demo",
    metrics: [
      countMetric("Orders to review", orderEntries.filter(entry => entry.status !== "delivered").length, "Sample orders in progress"),
      countMetric("Published items", products.length, "Items in this preview catalog"),
      moneyMetric("Funds held", orderEntries.filter(entry => entry.status === "in_transit").reduce((total, entry) => total + (entry.amount?.amountMinor ?? 0), 0), "Sample in-transit order value; not a live wallet balance"),
    ],
    entries,
    capabilities: dashboardCapabilities(sections),
  };
}
