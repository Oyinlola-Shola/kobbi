"use client";

import { useRouter } from "next/navigation";
import Image from "next/image";
import { useId, useState, type FormEvent, type KeyboardEvent } from "react";
import type { SearchSuggestion, StoreSummary } from "@kobbi/api-contracts";
import { useCatalogQuery } from "@/hooks/useCatalogQuery";
import { catalogApi } from "@/services/catalogApi";
import { useAutoAdvance } from "@/hooks/useAutoAdvance";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import { CloseIcon, SearchIcon } from "../ui/Icons";
import { SearchSuggestionList } from "./SearchSuggestionList";
import styles from "./HeaderSearch.module.css";

type HeaderSearchProps = {
  searchHints: string[];
  scopedStore: StoreSummary | null;
  autoFocus?: boolean;
  onNavigate?: () => void;
};

const hintRotationMilliseconds = 3500;

export function HeaderSearch({ searchHints, scopedStore, autoFocus = false, onNavigate }: HeaderSearchProps) {
  const router = useRouter();
  const listIdentifier = useId();
  const prefersReducedMotion = usePrefersReducedMotion();
  const [query, setQuery] = useState("");
  const [isExpanded, setIsExpanded] = useState(autoFocus);
  const [activeIndex, setActiveIndex] = useState(-1);
  const [hintIndex, setHintIndex] = useState(0);
  const [removedScopeSlug, setRemovedScopeSlug] = useState<string | null>(null);
  const activeStore = scopedStore && scopedStore.slug !== removedScopeSlug ? scopedStore : null;
  const suggestionQueryKey = isExpanded ? `${activeStore?.slug ?? ""}|${query.trim().toLowerCase()}` : null;
  const { data: suggestions, isLoading: isSearching } = useCatalogQuery<SearchSuggestion[]>(suggestionQueryKey, () => catalogApi.searchSuggestions(query, activeStore?.slug ?? null), []);
  const currentHint = activeStore ? `Search ${activeStore.name}` : (searchHints[hintIndex] ?? "");

  useAutoAdvance(() => setHintIndex((previousIndex) => (previousIndex + 1) % searchHints.length), hintRotationMilliseconds, query === "" && !activeStore && !prefersReducedMotion && searchHints.length > 1);

  function closeAndNavigate(href: string | undefined) {
    setIsExpanded(false);
    setQuery("");
    setActiveIndex(-1);
    onNavigate?.();
    if (href) {
      router.push(href);
    }
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    closeAndNavigate(suggestions[Math.max(activeIndex, 0)]?.href);
  }

  function handleKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === "Escape") {
      setIsExpanded(false);
      return;
    }
    const step = event.key === "ArrowDown" ? 1 : event.key === "ArrowUp" ? -1 : 0;
    if (step !== 0 && suggestions.length > 0) {
      event.preventDefault();
      setIsExpanded(true);
      setActiveIndex((previousIndex) => (previousIndex + step + suggestions.length) % suggestions.length);
    }
  }

  return (
    <div
      className={`${styles.omnibox} ${isExpanded ? styles.expanded : ""}`}
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
          setIsExpanded(false);
        }
      }}
    >
      <form role="search" className={styles.searchRow} onSubmit={handleSubmit}>
        <SearchIcon className={styles.searchIcon} />
        {activeStore ? (
          <span className={styles.storeChip}>
            <span className={styles.storeChipMark} style={{ backgroundColor: activeStore.cardColor }} aria-hidden="true">
              <Image src={activeStore.coverImageUrl} alt="" fill sizes="28px" className={styles.suggestionImage} />
            </span>
            <button type="button" className={styles.storeChipRemove} aria-label={`Search all of Kobbi instead of ${activeStore.name}`} onClick={() => setRemovedScopeSlug(activeStore.slug)}>
              <CloseIcon size={12} />
            </button>
          </span>
        ) : null}
        <span className={styles.inputSlot}>
          <input
            type="search"
            value={query}
            autoFocus={autoFocus}
            role="combobox"
            aria-expanded={isExpanded}
            aria-controls={listIdentifier}
            aria-activedescendant={activeIndex >= 0 ? `${listIdentifier}-${activeIndex}` : undefined}
            aria-label={activeStore ? `Search ${activeStore.name}` : "Search products and stores"}
            className={styles.searchInput}
            autoComplete="off"
            onFocus={() => setIsExpanded(true)}
            onChange={(event) => {
              setQuery(event.target.value);
              setActiveIndex(-1);
              setIsExpanded(true);
            }}
            onKeyDown={handleKeyDown}
          />
          {query === "" ? (
            <span key={currentHint} className={styles.hint} aria-hidden="true">
              {Array.from(currentHint).map((character, characterIndex) => (
                <span key={characterIndex} className={styles.hintCharacter} style={{ animationDelay: `${characterIndex * 14}ms` }}>
                  {character === " " ? "\u00a0" : character}
                </span>
              ))}
            </span>
          ) : null}
        </span>
      </form>
      {isExpanded ? (
        <SearchSuggestionList
          listIdentifier={listIdentifier}
          suggestions={suggestions}
          isSearching={isSearching}
          query={query}
          activeIndex={activeIndex}
          heading={activeStore ? `In ${activeStore.name}` : query === "" ? "Popular right now" : "Suggestions"}
          onNavigate={() => closeAndNavigate(undefined)}
        />
      ) : null}
    </div>
  );
}
