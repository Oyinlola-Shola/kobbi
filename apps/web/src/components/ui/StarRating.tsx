import { formatCompactCount } from "@/utils/formatCompactCount";
import { StarIcon } from "./Icons";
import styles from "./StarRating.module.css";

type StarRatingProps = {
  rating: number;
  reviewCount?: number;
  starSize?: number;
  countSuffix?: string;
  className?: string;
};

const starPositions = [1, 2, 3, 4, 5];

export function StarRating({ rating, reviewCount, starSize = 12, countSuffix = "", className = "" }: StarRatingProps) {
  const accessibleLabel = reviewCount === undefined ? `Average rating: ${rating}` : `Average rating: ${rating}, based on ${reviewCount} reviews`;
  return (
    <span className={`${styles.rating} ${className}`} role="img" aria-label={accessibleLabel}>
      <span className={styles.stars} style={{ height: starSize }}>
        {starPositions.map((position) => {
          const fillPercentage = Math.round(Math.min(Math.max(rating - position + 1, 0), 1) * 100);
          return (
            <span key={position} className={styles.star} style={{ width: starSize, height: starSize }}>
              <StarIcon size={starSize} className={styles.starEmpty} />
              <span className={styles.starFill} style={{ width: `${fillPercentage}%` }}>
                <StarIcon size={starSize} />
              </span>
            </span>
          );
        })}
      </span>
      {reviewCount === undefined ? null : <span className={styles.count}>({formatCompactCount(reviewCount)}){countSuffix}</span>}
    </span>
  );
}
