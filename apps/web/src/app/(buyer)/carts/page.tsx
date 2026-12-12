import type { Metadata } from "next";
import { CartPage } from "@/features/carts/components/CartPage";

export const metadata: Metadata = { title: "Your cart" };

export default function CartsPage() {
  return <CartPage />;
}
