"use client";

import type { AdministratorRole, DashboardReadModel, DashboardReadRequest } from "@kobbi/api-contracts";
import { useEffect, useMemo, useState } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { createDashboardApi } from "../api/dashboardApi";
import { DemoAdministratorRoleSelector, DashboardWorkspace } from "./DashboardWorkspace";
import chromeStyles from "./DashboardChrome.module.css";

type DashboardPageProps = {
  request: DashboardReadRequest;
  demoAdminRole?: AdministratorRole;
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

export function DashboardPage({ request, demoAdminRole = "admin" }: DashboardPageProps) {
  const api = useMemo(() => createDashboardApi(demoAdminRole), [demoAdminRole]);
  const [dashboardState, setDashboardState] = useState<
    | { requestKey: string; status: "loaded"; model: DashboardReadModel }
    | { requestKey: string; status: "failed"; error: unknown }
    | null
  >(null);
  const requestKey = JSON.stringify([request, demoAdminRole]);

  useEffect(() => {
    let isCurrent = true;
    api.readDashboard(request)
      .then((model) => isCurrent && setDashboardState({ requestKey, status: "loaded", model }))
      .catch((error: unknown) => isCurrent && setDashboardState({ requestKey, status: "failed", error }));
    return () => {
      isCurrent = false;
    };
  }, [api, request, requestKey]);

  if (!dashboardState || dashboardState.requestKey !== requestKey) {
    return <div className={chromeStyles.messagePage} role="status">Loading {requestHeading(request).toLowerCase()}…</div>;
  }
  if (dashboardState.status === "failed") {
    return (
      <div className={chromeStyles.messagePage} role="alert">
        {request.role === "admin" && catalogDataSource === "mock" ? (
          <DemoAdministratorRoleSelector role={demoAdminRole} section={request.section} />
        ) : null}
        <h1>{requestHeading(request)}</h1>
        <p>{errorMessage(dashboardState.error)}</p>
      </div>
    );
  }
  return <DashboardWorkspace request={request} model={dashboardState.model} administratorRole={demoAdminRole} />;
}
