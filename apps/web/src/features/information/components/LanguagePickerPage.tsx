import { CheckCircleIcon } from "@/components/ui/Icons";
import styles from "./LanguagePickerPage.module.css";

const availableLanguages = [
  { identifier: "en-NG", name: "English (Nigeria)", nativeName: "English", isAvailable: true },
  { identifier: "yo-NG", name: "Yoruba", nativeName: "Yorùbá", isAvailable: false },
  { identifier: "ig-NG", name: "Igbo", nativeName: "Asụsụ Igbo", isAvailable: false },
  { identifier: "ha-NG", name: "Hausa", nativeName: "Harshen Hausa", isAvailable: false },
  { identifier: "pcm-NG", name: "Nigerian Pidgin", nativeName: "Naijá", isAvailable: false },
  { identifier: "fr", name: "French", nativeName: "Français", isAvailable: false },
];

export function LanguagePickerPage() {
  return (
    <div className={styles.page}>
      <header>
        <h1 className={styles.title}>Language</h1>
        <p className={styles.lead}>Kobbi is available in English (Nigeria). More languages are on the way.</p>
      </header>
      <fieldset className={styles.languageList}>
        <legend className="visually-hidden">Choose a language</legend>
        {availableLanguages.map((language) => (
          <label key={language.identifier} className={styles.languageOption} data-available={language.isAvailable}>
            <input
              type="radio"
              name="language"
              value={language.identifier}
              defaultChecked={language.isAvailable}
              disabled={!language.isAvailable}
              className="visually-hidden"
            />
            <span className={styles.languageText}>
              <span className={styles.languageName} lang={language.identifier}>{language.nativeName}</span>
              <span className={styles.languageDescription}>{language.name}</span>
            </span>
            {language.isAvailable ? (
              <span className={styles.selectedMark}>
                <CheckCircleIcon size={22} />
                <span className="visually-hidden">Selected</span>
              </span>
            ) : (
              <span className={styles.comingSoon}>Coming soon</span>
            )}
          </label>
        ))}
      </fieldset>
    </div>
  );
}
