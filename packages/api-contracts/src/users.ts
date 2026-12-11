import type { IsoDateTimeString, UuidString } from "@kobbi/shared-types";

export type AuthenticatedUser = {
  id: UuidString;
  name: string;
  email: string;
  emailVerifiedAt: IsoDateTimeString | null;
  createdAt: IsoDateTimeString | null;
};
