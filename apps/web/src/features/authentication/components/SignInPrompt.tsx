import Link from "next/link";
import styles from "./SignInPrompt.module.css";

type SignInPromptProps = {
  title: string;
  body: string;
  returnPath: string;
};

export function SignInPrompt({ title, body, returnPath }: SignInPromptProps) {
  const returnQuery = `?next=${encodeURIComponent(returnPath)}`;
  return (
    <section className={styles.prompt} aria-labelledby="sign-in-prompt-title">
      <h2 id="sign-in-prompt-title" className={styles.title}>{title}</h2>
      <p className={styles.body}>{body}</p>
      <div className={styles.actions}>
        <Link href={`/sign-in${returnQuery}`} className={styles.primaryAction}>Sign in</Link>
        <Link href="/sign-up" className={styles.secondaryAction}>Create account</Link>
      </div>
    </section>
  );
}
