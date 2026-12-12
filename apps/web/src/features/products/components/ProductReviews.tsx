import Image from "next/image";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { StarRating } from "@/components/ui/StarRating";
import { formatCompactCount } from "@/utils/formatCompactCount";
import type { ProductDetail } from "../types/productTypes";
import { ReadAllReviews } from "./ReadAllReviews";
import { ReviewCard } from "./ReviewCard";
import styles from "./ProductDetailSections.module.css";

type ProductReviewsProps = {
  product: ProductDetail;
};

export function ProductReviews({ product }: ProductReviewsProps) {
  const rating = product.rating ?? 0;
  const reviewCount = product.reviewCount ?? 0;
  return (
    <div className={styles.reviews}>
      <div className={styles.reviewSummary}>
        <div>
          <p className={styles.averageRating}>{rating}</p>
          <StarRating rating={rating} />
          <p className={styles.ratingCount}>{formatCompactCount(reviewCount).toUpperCase()} ratings</p>
        </div>
        <ul className={styles.distribution} aria-label="Rating distribution">
          {product.ratingDistribution.map(({ stars, share }) => (
            <li key={stars} className={styles.distributionRow} aria-label={`${stars} stars: ${Math.round(share * 100)}%`}>
              <span className={styles.distributionLabel} aria-hidden="true">{stars}</span>
              <span className={styles.distributionTrack}>
                <span className={styles.distributionFill} style={{ width: `${Math.max(share * 100, 1)}%` }} />
              </span>
            </li>
          ))}
        </ul>
      </div>
      {product.reviewMediaUrls.length > 0 ? (
        <ul className={styles.mediaStrip} aria-label="Review media">
          {product.reviewMediaUrls.map((mediaUrl, mediaIndex) => (
            <li key={`${mediaUrl}-${mediaIndex}`} className={styles.mediaItem}>
              <Image src={mediaUrl} alt={`Review media ${mediaIndex + 1} of ${product.reviewMediaUrls.length}`} fill sizes="60px" className={styles.mediaImage} />
            </li>
          ))}
        </ul>
      ) : null}
      <HorizontalRail gap={12} edgePadding="0px" controlsCenterTop={81} className={styles.reviewRail}>
        {product.reviews.map((review, reviewIndex) => (
          <ReviewCard key={`${review.reviewerName}-${reviewIndex}`} review={review} reviewIndex={reviewIndex} />
        ))}
      </HorizontalRail>
      <ReadAllReviews reviews={product.reviews} />
    </div>
  );
}
