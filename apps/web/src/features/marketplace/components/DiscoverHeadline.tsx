"use client";

import Image from "next/image";
import { useInViewOnce } from "@/hooks/useInViewOnce";
import type { DiscoverHeadlineImage } from "../types/marketplaceHomeTypes";
import styles from "./DiscoverHeadline.module.css";

type DiscoverHeadlineProps = {
  images: DiscoverHeadlineImage[];
};

const headlineWords = ["Discover", "something", "you", "love"];
const imagePlacementClassNames = [styles.imageAfterDiscover, styles.imageAfterYou, styles.imageAfterLove];

export function DiscoverHeadline({ images }: DiscoverHeadlineProps) {
  const { elementReference, hasEnteredView } = useInViewOnce<HTMLDivElement>();

  return (
    <div ref={elementReference} className={`${styles.headlineArea} ${hasEnteredView ? styles.isVisible : ""}`}>
      <h2 className={styles.headline}>
        {headlineWords.map((word, wordIndex) => (
          <span key={word} className={styles.word} style={{ transitionDelay: `${wordIndex * 90}ms` }}>
            {word}
          </span>
        ))}
      </h2>
      {images.slice(0, imagePlacementClassNames.length).map((image, imageIndex) => (
        <span key={image.imageUrl} className={`${styles.floatingImage} ${imagePlacementClassNames[imageIndex] ?? ""}`} style={{ transitionDelay: `${300 + imageIndex * 140}ms` }} aria-hidden="true">
          <Image src={image.imageUrl} alt="" fill sizes="140px" className={styles.floatingImageInner} />
        </span>
      ))}
    </div>
  );
}
