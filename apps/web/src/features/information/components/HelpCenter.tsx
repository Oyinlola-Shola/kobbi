"use client";

import Link from "next/link";
import { useDeferredValue, useState } from "react";
import { EmptyState } from "@/components/ui/EmptyState";
import { ChevronDownIcon, SearchIcon } from "@/components/ui/Icons";
import { type HelpCenterTopic, helpCenterQuestions, helpCenterTopics } from "../content/helpCenterQuestions";
import styles from "./HelpCenter.module.css";

function matchesSearch(searchText: string, ...searchableTexts: string[]): boolean {
  const normalizedSearch = searchText.trim().toLowerCase();
  return normalizedSearch === "" || searchableTexts.some((searchableText) => searchableText.toLowerCase().includes(normalizedSearch));
}

export function HelpCenter() {
  const [searchText, setSearchText] = useState("");
  const [selectedTopic, setSelectedTopic] = useState<HelpCenterTopic | null>(null);
  const deferredSearchText = useDeferredValue(searchText);
  const matchingQuestions = helpCenterQuestions.filter(
    (helpQuestion) =>
      (selectedTopic === null || helpQuestion.topic === selectedTopic) && matchesSearch(deferredSearchText, helpQuestion.question, helpQuestion.answer, helpQuestion.topic),
  );
  const visibleTopics = helpCenterTopics.filter((topic) => matchingQuestions.some((helpQuestion) => helpQuestion.topic === topic));

  function clearFilters() {
    setSearchText("");
    setSelectedTopic(null);
  }

  return (
    <div className={styles.page}>
      <header className={styles.hero}>
        <h1 className={styles.title}>How can we help?</h1>
        <div className={styles.searchField}>
          <SearchIcon size={20} />
          <label htmlFor="help-search" className="visually-hidden">Search help articles</label>
          <input
            id="help-search"
            type="search"
            value={searchText}
            onChange={(changeEvent) => setSearchText(changeEvent.target.value)}
            placeholder="Search escrow, delivery, returns…"
            className={styles.searchInput}
            autoComplete="off"
          />
        </div>
        <div className={styles.topicChips} role="group" aria-label="Filter by topic">
          <button type="button" className={styles.topicChip} aria-pressed={selectedTopic === null} onClick={() => setSelectedTopic(null)}>All topics</button>
          {helpCenterTopics.map((topic) => (
            <button key={topic} type="button" className={styles.topicChip} aria-pressed={selectedTopic === topic} onClick={() => setSelectedTopic(topic)}>
              {topic}
            </button>
          ))}
        </div>
      </header>
      <p className="visually-hidden" aria-live="polite">
        {matchingQuestions.length === 1 ? "1 answer found" : `${matchingQuestions.length} answers found`}
      </p>
      {visibleTopics.length === 0 ? (
        <div className={styles.emptyCard}>
          <EmptyState
            illustration="search"
            title="No answers match your search"
            body="Try different words, like “escrow”, “delivery”, or “return”, or browse all topics."
            action={{ label: "Show all answers", onClick: clearFilters }}
          />
        </div>
      ) : (
        visibleTopics.map((topic) => (
          <section key={topic} className={styles.topicSection} aria-label={topic}>
            <h2 className={styles.topicTitle}>{topic}</h2>
            <div className={styles.questionList}>
              {matchingQuestions
                .filter((helpQuestion) => helpQuestion.topic === topic)
                .map((helpQuestion) => (
                  <details key={helpQuestion.identifier} className={styles.question} id={helpQuestion.identifier}>
                    <summary className={styles.questionSummary}>
                      <span>{helpQuestion.question}</span>
                      <ChevronDownIcon size={18} className={styles.questionChevron} />
                    </summary>
                    <p className={styles.answer}>{helpQuestion.answer}</p>
                  </details>
                ))}
            </div>
          </section>
        ))
      )}
      <aside className={styles.contactCard}>
        <div>
          <p className={styles.contactTitle}>Still need help?</p>
          <p className={styles.contactBody}>Start with the store you bought from. For anything else, learn how Kobbi keeps you safe.</p>
        </div>
        <Link href="/about/trust" className={styles.contactLink}>Trust and safety</Link>
      </aside>
    </div>
  );
}
