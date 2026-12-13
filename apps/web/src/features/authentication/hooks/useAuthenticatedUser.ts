"use client";

import { useSyncExternalStore } from "react";
import {
  getAuthenticatedUserSnapshot,
  getServerAuthenticatedUserSnapshot,
  markAuthenticatedUserSignedOut,
  refreshAuthenticatedUser,
  subscribeAuthenticatedUser,
} from "@/services/authenticatedUserStore";

export function useAuthenticatedUser() {
  const authenticatedUserState = useSyncExternalStore(subscribeAuthenticatedUser, getAuthenticatedUserSnapshot, getServerAuthenticatedUserSnapshot);
  return { authenticatedUserState, markSignedOut: markAuthenticatedUserSignedOut, retry: refreshAuthenticatedUser };
}
