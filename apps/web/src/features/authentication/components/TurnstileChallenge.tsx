"use client";

import Script from "next/script";
import { useCallback, useEffect, useRef } from "react";
import { turnstileScriptUrl, turnstileSiteKey } from "@/config/turnstileConfiguration";
import styles from "./AuthenticationForm.module.css";

type TurnstileRenderOptions = {
  sitekey: string;
  action: string;
  callback: (token: string) => void;
  "expired-callback": () => void;
  "error-callback": () => void;
};

type TurnstileBrowserApi = {
  render: (container: HTMLElement, options: TurnstileRenderOptions) => string;
  reset: (widgetId: string) => void;
  remove: (widgetId: string) => void;
};

type TurnstileChallengeProps = {
  action: string;
  resetCount: number;
  onTokenChange: (token: string) => void;
};

function readTurnstileBrowserApi(): TurnstileBrowserApi | undefined {
  return (window as Window & { turnstile?: TurnstileBrowserApi }).turnstile;
}

export function TurnstileChallenge({ action, resetCount, onTokenChange }: TurnstileChallengeProps) {
  const containerReference = useRef<HTMLDivElement>(null);
  const widgetIdentifierReference = useRef<string | null>(null);
  const tokenChangeReference = useRef(onTokenChange);

  useEffect(() => {
    tokenChangeReference.current = onTokenChange;
  }, [onTokenChange]);

  const renderChallenge = useCallback(() => {
    const turnstileBrowserApi = readTurnstileBrowserApi();
    if (!turnstileSiteKey || !turnstileBrowserApi || !containerReference.current || widgetIdentifierReference.current) {
      return;
    }
    widgetIdentifierReference.current = turnstileBrowserApi.render(containerReference.current, {
      sitekey: turnstileSiteKey,
      action,
      callback: (token) => tokenChangeReference.current(token),
      "expired-callback": () => tokenChangeReference.current(""),
      "error-callback": () => tokenChangeReference.current(""),
    });
  }, [action]);

  useEffect(() => {
    renderChallenge();
    return () => {
      const widgetIdentifier = widgetIdentifierReference.current;
      if (widgetIdentifier) {
        readTurnstileBrowserApi()?.remove(widgetIdentifier);
        widgetIdentifierReference.current = null;
      }
    };
  }, [renderChallenge]);

  useEffect(() => {
    const widgetIdentifier = widgetIdentifierReference.current;
    if (resetCount > 0 && widgetIdentifier) {
      readTurnstileBrowserApi()?.reset(widgetIdentifier);
      tokenChangeReference.current("");
    }
  }, [resetCount]);

  if (!turnstileSiteKey) {
    return null;
  }

  return (
    <>
      <Script src={turnstileScriptUrl} strategy="afterInteractive" onReady={renderChallenge} />
      <div ref={containerReference} className={styles.turnstileChallenge} />
    </>
  );
}
