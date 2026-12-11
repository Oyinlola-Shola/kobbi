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
    <h2 id={headingIdentifier} className={styles.heading}>
      <Link href={href} className={styles.headingLink}>
        {title}
        <ChevronRightIcon width={18} height={18} className={styles.headingChevron} />
      </Link>
    </h2>
  );
}
