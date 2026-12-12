import styles from "./AuthenticationForm.module.css";

type AuthenticationSubmitButtonProps = {
  label: string;
  busyLabel: string;
  isBusy: boolean;
};

export function AuthenticationSubmitButton({ label, busyLabel, isBusy }: AuthenticationSubmitButtonProps) {
  return (
    <button type="submit" className={styles.submitButton} aria-busy={isBusy} aria-disabled={isBusy}>
      {isBusy ? (
        <>
          <span className={styles.spinner} aria-hidden="true" />
          <span className="visually-hidden">{busyLabel}</span>
        </>
      ) : (
        label
      )}
    </button>
  );
}
