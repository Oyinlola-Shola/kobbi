import type { StoreWordmarkStyle } from "@kobbi/api-contracts";
import styles from "./StoreWordmark.module.css";

type StoreWordmarkProps = {
  name: string;
  wordmarkStyle: StoreWordmarkStyle;
  size?: "card" | "banner" | "small";
  className?: string;
};

export function StoreWordmark({ name, wordmarkStyle, size = "card", className = "" }: StoreWordmarkProps) {
  return <span className={`${styles.wordmark} ${styles[wordmarkStyle]} ${styles[size]} ${className}`}>{name}</span>;
}
