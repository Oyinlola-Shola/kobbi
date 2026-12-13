"use client";

import type { ActivityEvent, AdministratorRole, DashboardEntry } from "@kobbi/api-contracts";
import { useEffect, useMemo, useState } from "react";
import { DashboardEntries } from "./DashboardEntries";
import { createCommunicationApi, getDemoActor } from "../api/communicationApi";
import { catalogDataSource } from "@/config/apiConfiguration";
import recordsStyles from "./DashboardRecords.module.css";
import styles from "./DashboardActivity.module.css";

function activityEntry(event: ActivityEvent): DashboardEntry {
  const action = event.action.replaceAll(".", " ").replaceAll("_", " ");
  return {
    id: event.id,
    reference: event.id,
    title: action.charAt(0).toUpperCase() + action.slice(1),
    subtitle: `${event.actorName} · ${event.outcome === "success" ? "Completed" : "Denied"}`,
    status: event.outcome,
    statusLabel: event.outcome === "success" ? "Recorded" : "Denied",
    updatedAt: event.occurredAt,
    amount: null,
    detail: event.subject,
  };
}

export function DashboardActivity({
  role,
  administratorRole,
}: {
  role: "buyer" | "admin";
  administratorRole: AdministratorRole;
}) {
  const actor = catalogDataSource === "mock" ? getDemoActor(role === "admin" ? administratorRole : "buyer") : undefined;
  const api = useMemo(() => createCommunicationApi(actor), [actor]);
  const actorKey = actor?.id ?? "authenticated";
  const [state, setState] = useState<{ actorKey: string; events: ActivityEvent[] } | { actorKey: string; error: string } | null>(null);

  useEffect(() => {
    let isCurrent = true;
    api.getActivity()
      .then((events) => isCurrent && setState({ actorKey, events }))
      .catch((error: unknown) => isCurrent && setState({ actorKey, error: error instanceof Error ? error.message : "Activity could not load." }));
    return () => {
      isCurrent = false;
    };
  }, [api, actorKey]);

  if (!state || state.actorKey !== actorKey) {
    return <p className={styles.stateMessage} role="status">Loading recent activity…</p>;
  }
  if ("error" in state) {
    return <p className={styles.stateMessage} role="alert">{state.error}</p>;
  }

  const entries = state.events.map(activityEntry);
  const statuses = Array.from(new Map(entries.map((entry) => [entry.status, entry.statusLabel])).entries());
  return (
    <section className={recordsStyles.records} aria-labelledby="dashboard-records-heading">
      <div className={recordsStyles.recordsHeading}>
        <div><h2 id="dashboard-records-heading">Recent activity</h2><p>Names and recorded outcomes come from the activity service.</p></div>
      </div>
      <ActivitySearch entries={entries} statuses={statuses} />
    </section>
  );
}

function ActivitySearch({ entries, statuses }: { entries: DashboardEntry[]; statuses: [string, string][] }) {
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("");
  return (
    <div className={styles.activityFilters}>
      <label className={recordsStyles.filterControl}>
        <span className="visually-hidden">Search activity</span>
        <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search activity" type="search" />
      </label>
      <label className={recordsStyles.filterControl}>
        <span className="visually-hidden">Filter activity outcome</span>
        <select value={status} onChange={(event) => setStatus(event.target.value)}>
          <option value="">All outcomes</option>
          {statuses.map(([value, label]) => <option value={value} key={value}>{label}</option>)}
        </select>
      </label>
      <div className={recordsStyles.entryList}><DashboardEntries entries={entries} search={search} status={status} /></div>
    </div>
  );
}
