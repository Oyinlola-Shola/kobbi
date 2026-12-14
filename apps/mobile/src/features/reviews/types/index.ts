import type { DueReviewReminder, SubmitReviewRequest } from '@kobbi/api-contracts';

export type ReviewReminderState = {
  reminder: DueReviewReminder | null;
  isBusy: boolean;
  error: string | null;
  submitted: boolean;
  snooze: () => void;
  dismiss: () => void;
  submit: (request: SubmitReviewRequest) => void;
  closeSuccess: () => void;
};
