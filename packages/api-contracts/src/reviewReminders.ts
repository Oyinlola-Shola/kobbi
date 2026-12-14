export type DueReviewReminder = {
  id: string;
  buyerEmail: string;
  productName: string;
  storeName: string;
};

export type SubmitReviewRequest = {
  rating: number;
  body: string;
};

export type ReviewRemindersApi = {
  getDueReminder: () => Promise<DueReviewReminder | null>;
  snoozeReminder: (reminderId: string) => Promise<void>;
  dismissReminder: (reminderId: string) => Promise<void>;
  submitReview: (reminderId: string, request: SubmitReviewRequest) => Promise<void>;
};
