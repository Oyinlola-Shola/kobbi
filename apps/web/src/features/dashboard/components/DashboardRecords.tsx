"use client";

import type { DashboardReadModel, DashboardReadRequest } from "@kobbi/api-contracts";
import { useState } from "react";
import { adminInspectionGuidance, isAdminInspectionSection, previewOverviewSections } from "../constants";
import { DashboardEntries } from "./DashboardEntries";
import styles from "./DashboardRecords.module.css";

export function DashboardRecords({ request, model }: { request: DashboardReadRequest; model: DashboardReadModel }) {
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("");
  const statuses = Array.from(new Map(model.entries.map((entry) => [entry.status, entry.statusLabel])).entries());
  const inspection = request.role === "admin" && isAdminInspectionSection(request.section)
    ? adminInspectionGuidance[request.section] : undefined;
  const entryLinks: Record<string, string> = {};
  if (request.role === "admin" && request.section === "overview" && model.dataMode === "demo") {
    for (const [id, section] of Object.entries(previewOverviewSections)) {
      if (model.capabilities.some((capability) => capability.section === section && capability.enabled)) {
        entryLinks[id] = `/administration?view=${section}`;
      }
    }
  }

  return (
    <section className={styles.records} aria-labelledby="dashboard-records-heading">
      <div className={styles.recordsHeading}>
        <div>
          <h2 id="dashboard-records-heading">{request.section === "overview" ? "Recent activity" : model.heading}</h2>
          <p>Search, filter by status, or open a row to inspect details.</p>
        </div>
        <div className={styles.filters}>
          <label className={styles.filterControl}>
            <span className="visually-hidden">Search records</span>
            <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search records" type="search" />
          </label>
          <label className={styles.filterControl}>
            <span className="visually-hidden">Filter by status</span>
            <select value={status} onChange={(event) => setStatus(event.target.value)}>
              <option value="">All statuses</option>
              {statuses.map(([value, label]) => <option value={value} key={value}>{label}</option>)}
            </select>
          </label>
        </div>
      </div>
      {inspection ? <p className={styles.actionNotice}><strong>{inspection.action} unavailable.</strong> {inspection.unavailableReason}</p> : null}
      <DashboardEntries entries={model.entries} search={search} status={status} inspection={inspection} entryLinks={entryLinks}
        isPreview={request.role === "admin" && model.dataMode === "demo"}
        isOrderPreview={request.section === "orders" && model.dataMode === "demo" && model.role === request.role && model.section === "orders"} />
    </section>
  );
}
