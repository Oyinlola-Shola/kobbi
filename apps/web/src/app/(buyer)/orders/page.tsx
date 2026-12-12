import type { Metadata } from "next";
import { OrdersPage } from "@/features/orders/components/OrdersPage";

export const metadata: Metadata = { title: "Orders" };

export default function BuyerOrdersPage() {
  return <OrdersPage />;
}
