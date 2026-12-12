import styles from "./PageSkeleton.module.css";

type PageSkeletonProps = {
  label: string;
};

export function PageSkeleton({ label }: PageSkeletonProps) {
  return (
    <div className={styles.skeleton} role="status" aria-label={label}>
      <span className={`${styles.block} ${styles.title}`} />
      <span className={`${styles.block} ${styles.line}`} />
      <div className={styles.grid}>
        {Array.from({ length: 6 }, (_, blockIndex) => (
          <span key={blockIndex} className={`${styles.block} ${styles.tile}`} />
        ))}
      </div>
    </div>
  );
}
