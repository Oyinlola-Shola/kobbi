import Image from "next/image";
import Link from "next/link";
import type { SearchSuggestion } from "@kobbi/api-contracts";
import { EmptyState } from "../ui/EmptyState";
import styles from "./HeaderSearch.module.css";

type SearchSuggestionListProps = {
  listIdentifier: string;
  suggestions: SearchSuggestion[];
  activeIndex: number;
  heading: string;
  isSearching: boolean;
  query: string;
  onNavigate: () => void;
};

export function SearchSuggestionList({ listIdentifier, suggestions, activeIndex, heading, isSearching, query, onNavigate }: SearchSuggestionListProps) {
  return (
    <div className={styles.suggestionPanel}>
      {suggestions.length === 0 && !isSearching ? (
        <EmptyState illustration="search" size="compact" title={`No matches for "${query.trim()}"`} body="Try a store name, a category like Beauty, or a simpler word." />
      ) : (
        <p className={styles.suggestionHeading}>{heading}</p>
      )}
      <ul id={listIdentifier} role="listbox" aria-label={heading}>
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
