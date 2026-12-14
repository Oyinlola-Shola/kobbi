import type { DueReviewReminder, ReviewRemindersApi, SubmitReviewRequest } from '@kobbi/api-contracts';
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { reviewErrors } from '../errors';
import type { ReviewReminderState } from '../types';

type Snapshot = {
  session: object;
  api: ReviewRemindersApi;
  reminder: DueReviewReminder;
  isBusy: boolean;
  error: string | null;
  submitted: boolean;
};

const ReviewRemindersContext = createContext<ReviewReminderState | null>(null);

export function ReviewRemindersProvider({ api, children }: { api?: ReviewRemindersApi; children: ReactNode }) {
  const { session } = useAuthenticationSession();
  const [snapshot, setSnapshot] = useState<Snapshot | null>(null);
  const current = useRef({ session, api });
  const busy = useRef(false);
  const mounted = useRef(true);
  current.current = { session, api };

  useEffect(() => {
    mounted.current = true;
    return () => { mounted.current = false; };
  }, []);

  useEffect(() => {
    let active = true;
    busy.current = false;
    setSnapshot(null);
    if (session && api) {
      Promise.resolve().then(() => current.current.session === session && current.current.api === api
        ? api.getDueReminder() : null).then(reminder => {
        if (!active || current.current.session !== session || current.current.api !== api || !reminder) {
          return;
        }
        if (reminder.buyerEmail.trim().toLowerCase() !== session.email.trim().toLowerCase()) {
          console.warn(reviewErrors.accountMismatch);
          return;
        }
        setSnapshot({ session, api, reminder, isBusy: false, error: null, submitted: false });
      }).catch(() => {
        if (active && current.current.session === session && current.current.api === api) {
          console.warn(reviewErrors.load);
        }
      });
    }
    return () => { active = false; };
  }, [session, api]);

  const visible = snapshot?.session === session && snapshot.api === api ? snapshot : null;
  const perform = useCallback((operation: 'snooze' | 'dismiss' | 'submit', request?: SubmitReviewRequest) => {
    if (!visible || busy.current || current.current.session !== visible.session || current.current.api !== visible.api) {
      return;
    }
    busy.current = true;
    setSnapshot({ ...visible, isBusy: true, error: null });
    const task = Promise.resolve().then(() => {
      if (!mounted.current || current.current.session !== visible.session || current.current.api !== visible.api) {
        return;
      }
      if (operation === 'submit' && request) {
        return visible.api.submitReview(visible.reminder.id, request);
      }
      return operation === 'snooze'
        ? visible.api.snoozeReminder(visible.reminder.id)
        : visible.api.dismissReminder(visible.reminder.id);
    });
    task.then(() => {
      if (!mounted.current || current.current.session !== visible.session || current.current.api !== visible.api) {
        return;
      }
      busy.current = false;
      setSnapshot(operation === 'submit' ? { ...visible, isBusy: false, error: null, submitted: true } : null);
    }).catch(() => {
      if (!mounted.current || current.current.session !== visible.session || current.current.api !== visible.api) {
        return;
      }
      busy.current = false;
      setSnapshot({ ...visible, isBusy: false, error: operation === 'submit' ? reviewErrors.submit : reviewErrors.action });
    });
  }, [visible]);

  const value = useMemo<ReviewReminderState>(() => ({
    reminder: visible?.reminder ?? null,
    isBusy: visible?.isBusy ?? false,
    error: visible?.error ?? null,
    submitted: visible?.submitted ?? false,
    snooze: () => perform('snooze'),
    dismiss: () => perform('dismiss'),
    submit: request => perform('submit', request),
    closeSuccess: () => setSnapshot(null),
  }), [visible, perform]);
  return <ReviewRemindersContext.Provider value={value}>{children}</ReviewRemindersContext.Provider>;
}

export function useReviewReminders(): ReviewReminderState | null {
  return useContext(ReviewRemindersContext);
}
