import Image from "next/image";
import Link from "next/link";
import type { SearchSuggestion } from "@/features/discovery/api/searchMockCatalog";
import styles from "./HeaderSearch.module.css";

type SearchSuggestionListProps = {
  listIdentifier: string;
  suggestions: SearchSuggestion[];
  activeIndex: number;
  heading: string;
  onNavigate: () => void;
};

export function SearchSuggestionList({ listIdentifier, suggestions, activeIndex, heading, onNavigate }: SearchSuggestionListProps) {
  return (
    <div className={styles.suggestionPanel}>
      <p className={styles.suggestionHeading}>{suggestions.length === 0 ? "No matches yet" : heading}</p>
      <ul id={listIdentifier} role="listbox" aria-label={heading} className={styles.suggestionList}>
        {suggestions.map((suggestion, suggestionIndex) => (
          <li key={`${suggestion.kind}-${suggestion.href}`} role="option" id={`${listIdentifier}-${suggestionIndex}`} aria-selected={suggestionIndex === activeIndex}>
            <Link href={suggestion.href} className={`${styles.suggestion} ${suggestionIndex === activeIndex ? styles.activeSuggestion : ""}`} onClick={onNavigate} tabIndex={-1}>
              <span className={`${styles.suggestionThumbnail} ${suggestion.kind === "store" ? styles.storeThumbnail : ""}`}>
                {suggestion.imageUrl ? <Image src={suggestion.imageUrl} alt="" fill sizes="40px" className={styles.suggestionImage} /> : null}
              </span>
              <span className={styles.suggestionText}>
                <span className={styles.suggestionLabel}>{suggestion.label}</span>
                <span className={styles.suggestionSecondary}>{suggestion.secondaryLabel}</span>
              </span>
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}
