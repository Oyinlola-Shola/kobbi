import { formatCompactCount } from "@/utils/formatCompactCount";
import { StarIcon } from "./Icons";
import styles from "./StarRating.module.css";

type StarRatingProps = {
  rating: number;
  reviewCount: number;
};

const starPositions = [1, 2, 3, 4, 5];

export function StarRating({ rating, reviewCount }: StarRatingProps) {
  return (
    <div className={styles.rating} role="img" aria-label={`Average rating: ${rating}, based on ${reviewCount} reviews`}>
      <span className={styles.stars}>
        {starPositions.map((position) => {
          const fillPercentage = Math.round(Math.min(Math.max(rating - position + 1, 0), 1) * 100);
          return (
            <span key={position} className={styles.star}>
              <StarIcon className={styles.starEmpty} width={14} height={14} />
              <span className={styles.starFill} style={{ width: `${fillPercentage}%` }}>
                <StarIcon width={14} height={14} />
              </span>
            </span>
          );
        })}
      </span>
      <span className={styles.count}>({formatCompactCount(reviewCount)})</span>
    </div>
  );
}
