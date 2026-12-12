import Link from "next/link";
import { ChevronRightIcon } from "@/components/ui/Icons";
import styles from "./SectionHeading.module.css";

type SectionHeadingProps = {
  headingIdentifier: string;
  title: string;
  href?: string;
};

export function SectionHeading({ headingIdentifier, title, href }: SectionHeadingProps) {
  if (!href) {
    return <h2 id={headingIdentifier} className={styles.heading}>{title}</h2>;
  }
  return (
    <Link href={href} className={styles.headingLink}>
      <h2 id={headingIdentifier} className={styles.heading}>{title}</h2>
      <span className={styles.arrowCircle} aria-hidden="true">
        <ChevronRightIcon size={14} />
      </span>
    </Link>
  );
}
