import { StarRating } from "@/components/ui/StarRating";
import type { ProductReview } from "../types/productTypes";
import styles from "./ProductDetailSections.module.css";

const avatarColors = ["rgb(217, 123, 158)", "rgb(248, 219, 103)", "rgb(126, 186, 232)", "rgb(146, 214, 170)", "rgb(196, 160, 238)"];
const reviewDateFormatter = new Intl.DateTimeFormat("en-US", { month: "long", day: "numeric", year: "numeric", timeZone: "UTC" });

export function ReviewCard({ review, reviewIndex }: { review: ProductReview; reviewIndex: number }) {
  return (
    <article className={styles.reviewCard}>
      <StarRating rating={review.rating} />
      {review.title ? <p className={styles.reviewTitle}>{review.title}</p> : null}
      <p className={styles.reviewBody}>{review.body}</p>
      <p className={styles.reviewer}>
        <span className={styles.reviewerAvatar} style={{ backgroundColor: avatarColors[reviewIndex % avatarColors.length] }} aria-hidden="true">{review.reviewerName.charAt(0)}</span>
        {review.reviewerName.split(" ")[0]} · {reviewDateFormatter.format(new Date(review.reviewedOn))}
      </p>
    </article>
  );
}
