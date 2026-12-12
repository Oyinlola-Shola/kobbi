"use client";

import Link from "next/link";
import { useMockCartItemCount } from "@/features/carts/api/useMockCart";
import { CartFilledIcon } from "../ui/Icons";
import styles from "./FloatingCartButton.module.css";

export function FloatingCartButton() {
  const cartItemCount = useMockCartItemCount();
  return (
    <Link href="/carts" className={`${styles.floatingCartButton} ${cartItemCount > 0 ? styles.hasItems : ""}`} aria-label={cartItemCount > 0 ? `View cart, ${cartItemCount} items` : "View cart"}>
      <CartFilledIcon size={24} />
      {cartItemCount > 0 ? <span aria-hidden="true">{cartItemCount}</span> : null}
    </Link>
  );
}
