"use client";

import { useState } from "react";
import type { ProductReview } from "../types/productTypes";
import { ReviewCard } from "./ReviewCard";
import styles from "./ProductDetailSections.module.css";

type ReadAllReviewsProps = {
  reviews: ProductReview[];
};

export function ReadAllReviews({ reviews }: ReadAllReviewsProps) {
  const [isShowingAllReviews, setIsShowingAllReviews] = useState(false);
  return (
    <>
      {isShowingAllReviews ? (
        <div className={styles.allReviews}>
          {reviews.map((review, reviewIndex) => (
            <ReviewCard key={`${review.reviewerName}-${reviewIndex}`} review={review} reviewIndex={reviewIndex} />
          ))}
        </div>
      ) : null}
      <button type="button" className={`${styles.pillButton} ${styles.largePillButton}`} aria-expanded={isShowingAllReviews} onClick={() => setIsShowingAllReviews((wasShowing) => !wasShowing)}>
        {isShowingAllReviews ? "Show fewer reviews" : "Read more reviews"}
      </button>
    </>
  );
}
