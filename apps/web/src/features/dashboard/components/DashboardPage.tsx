"use client";

import type { AdministratorRole, DashboardReadModel, DashboardReadRequest } from "@kobbi/api-contracts";
import { useEffect, useMemo, useState } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { createDashboardApi } from "../api/dashboardApi";
import { DashboardWorkspace } from "./DashboardWorkspace";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { SignInPrompt } from "@/features/authentication/components/SignInPrompt";
import { readMockSessionAccount } from "@/services/mockAuthenticationApi";
import chromeStyles from "./DashboardChrome.module.css";

type DashboardPageProps = {
  request: DashboardReadRequest;
  demoAdminRole?: AdministratorRole;
  conversationId?: string;
};

function requestHeading(request: DashboardReadRequest): string {
  return request.role === "store" ? "Store dashboard" : request.role === "admin" ? "Admin dashboard" : "Buyer dashboard";
}

function errorMessage(error: unknown): string {
  if (typeof error === "object" && error !== null && "httpStatusCode" in error) {
    if (error.httpStatusCode === 401 || error.httpStatusCode === 403) {
      return "This account cannot read this dashboard. Sign in with an eligible account or contact an administrator.";
    }
    if (error.httpStatusCode === 404) {
      return "This dashboard or store could not be found.";
    }
  }
  return "The dashboard could not load. Check your connection and try again.";
}

export function DashboardPage({ request, demoAdminRole = "admin", conversationId }: DashboardPageProps) {
  const { authenticatedUserState, retry } = useAuthenticatedUser();
  const userId = authenticatedUserState.status === "signedIn" ? authenticatedUserState.user.id : null;
  const administratorRole = catalogDataSource === "mock" ? (readMockSessionAccount()?.role === "superadmin" ? "superadmin" : "admin") : demoAdminRole;
  const api = useMemo(() => createDashboardApi(administratorRole), [administratorRole]);
  const [dashboardState, setDashboardState] = useState<
    | { requestKey: string; status: "loaded"; model: DashboardReadModel }
    | { requestKey: string; status: "failed"; error: unknown }
    | null
  >(null);
  const requestKey = JSON.stringify([request, administratorRole, userId]);

  useEffect(() => {
    if (!userId) {
      return;
    }
    let isCurrent = true;
    api.readDashboard(request)
      .then((model) => isCurrent && setDashboardState({ requestKey, status: "loaded", model }))
      .catch((error: unknown) => isCurrent && setDashboardState({ requestKey, status: "failed", error }));
    return () => {
      isCurrent = false;
    };
  }, [api, request, requestKey, userId]);

  if (authenticatedUserState.status === "signedOut") {
    return <SignInPrompt title="Sign in to your dashboard" body="Your dashboard and messages are available after you sign in." returnPath={request.role === "store" ? `/seller/stores/${request.storeSlug}/dashboard` : request.role === "admin" ? "/administration" : "/account/dashboard"} />;
  }
  if (authenticatedUserState.status === "failed") {
    return <div className={chromeStyles.messagePage} role="alert">{authenticatedUserState.message} <button type="button" onClick={() => void retry()}>Try again</button></div>;
  }

  if (!dashboardState || dashboardState.requestKey !== requestKey) {
    return <div className={chromeStyles.messagePage} role="status">Loading {requestHeading(request).toLowerCase()}…</div>;
  }
  if (dashboardState.status === "failed") {
    return (
      <div className={chromeStyles.messagePage} role="alert">
        <h1>{requestHeading(request)}</h1>
        <p>{errorMessage(dashboardState.error)}</p>
      </div>
    );
  }
  return <DashboardWorkspace request={request} model={dashboardState.model} administratorRole={administratorRole} conversationId={conversationId} />;
}
