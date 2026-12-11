"use client";

import { useState } from "react";
import { useAutoAdvance } from "@/hooks/useAutoAdvance";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import { SearchIcon } from "../ui/Icons";
import styles from "./RotatingSearchField.module.css";

type RotatingSearchFieldProps = {
  searchHints: string[];
};

const hintRotationMilliseconds = 3500;

export function RotatingSearchField({ searchHints }: RotatingSearchFieldProps) {
  const [query, setQuery] = useState("");
  const [hintIndex, setHintIndex] = useState(0);
  const prefersReducedMotion = usePrefersReducedMotion();
  const currentHint = searchHints[hintIndex] ?? "";

  useAutoAdvance(
    () => setHintIndex((previousIndex) => (previousIndex + 1) % searchHints.length),
    hintRotationMilliseconds,
    query === "" && !prefersReducedMotion && searchHints.length > 1,
  );

  return (
    <form role="search" action="/search" className={styles.searchForm}>
      <SearchIcon className={styles.searchIcon} />
      <input
        type="search"
        name="q"
        value={query}
        onChange={(event) => setQuery(event.target.value)}
        aria-label="Search products and stores"
        className={styles.searchInput}
        autoComplete="off"
      />
      {query === "" ? (
        <span key={hintIndex} className={styles.hint} aria-hidden="true">
          {Array.from(currentHint).map((character, characterIndex) => (
            <span key={characterIndex} className={styles.hintCharacter} style={{ animationDelay: `${characterIndex * 18}ms` }}>
              {character === " " ? "\u00a0" : character}
            </span>
          ))}
        </span>
      ) : null}
    </form>
  );
}
