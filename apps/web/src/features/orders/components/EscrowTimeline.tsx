import { escrowTimelineStages } from "../api/escrowTimelineStages";
import styles from "./EscrowTimeline.module.css";

export function EscrowTimeline({ label = "How escrow works" }: { label?: string }) {
  return (
    <ol className={styles.timeline} aria-label={label}>
      {escrowTimelineStages.map((stage, stageIndex) => (
        <li key={stage.title} className={styles.stage}>
          <span className={styles.marker} aria-hidden="true">{stageIndex + 1}</span>
          <div className={styles.stageText}>
            <p className={styles.stageTitle}>{stage.title}</p>
            <p className={styles.stageDescription}>{stage.description}</p>
          </div>
        </li>
      ))}
    </ol>
  );
}
