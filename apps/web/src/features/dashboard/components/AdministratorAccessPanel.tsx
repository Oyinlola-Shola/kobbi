"use client";

import type { ActivityEvent, AdministrationPermission, AdministratorAccount } from "@kobbi/api-contracts";
import { useEffect, useMemo, useState, type FormEvent } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { createAdministratorManagementApi } from "../api/administratorManagementApi";
import { readDashboardRequestErrorMessage } from "../errors";
import { AdministratorAccounts, readablePermission } from "./AdministratorAccounts";
import styles from "./AdministratorAccessPanel.module.css";

type PanelState =
  | { status: "loaded"; access: Awaited<ReturnType<ReturnType<typeof createAdministratorManagementApi>["getAccess"]>>; administrators: AdministratorAccount[]; audit: ActivityEvent[] }
  | { status: "failed"; message: string }
  | null;

export function AdministratorAccessPanel() {
  const api = useMemo(() => createAdministratorManagementApi(), []);
  const [panelState, setPanelState] = useState<PanelState>(null);
  const [displayName, setDisplayName] = useState("");
  const [email, setEmail] = useState("");
  const [permissions, setPermissions] = useState<AdministrationPermission[]>([]);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [formMessage, setFormMessage] = useState("");
  const isPreview = catalogDataSource === "mock";

  useEffect(() => {
    let isCurrent = true;
    Promise.all([api.getAccess(), api.getAuditLog()])
      .then(async ([access, audit]) => {
        const administrators = access.canManageAdministrators ? await api.listAdministrators() : [];
        return { access, administrators, audit };
      })
      .then((result) => isCurrent && setPanelState({ status: "loaded", ...result }))
      .catch((error: unknown) => isCurrent && setPanelState({ status: "failed", message: readDashboardRequestErrorMessage(error, "The administrator access view could not load.") }));
    return () => {
      isCurrent = false;
    };
  }, [api]);

  async function submitAdministrator(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setIsSubmitting(true);
    setFormMessage("");
    try {
      const created = await api.createAdministrator({ displayName, email, permissions });
      setPanelState((current) => current?.status === "loaded" ? { ...current, administrators: [...current.administrators, created] } : current);
      setDisplayName("");
      setEmail("");
      setPermissions([]);
      setFormMessage(await refreshAudit(`${created.displayName} was added with ${created.permissions.length} selected permissions.`));
    } catch (error) {
      setFormMessage(readDashboardRequestErrorMessage(error, "The administrator could not be created."));
    } finally {
      setIsSubmitting(false);
    }
  }

  async function refreshAudit(successMessage: string): Promise<string> {
    try {
      const audit = await api.getAuditLog();
      setPanelState((current) => current?.status === "loaded" ? { ...current, audit } : current);
      return successMessage;
    } catch (error) {
      return `${successMessage} ${readDashboardRequestErrorMessage(error, "Audit history could not be refreshed.")}`;
    }
  }

  async function updatePermissions(id: string, selected: AdministrationPermission[]): Promise<string> {
    const updated = await api.updateAdministratorPermissions(id, selected);
    setPanelState((current) => current?.status === "loaded" ? {
      ...current, administrators: current.administrators.map((account) => account.id === updated.id ? updated : account),
    } : current);
    return refreshAudit(`Permissions for ${updated.displayName} were updated.`);
  }

  if (!panelState) {
    return <p className={styles.stateMessage} role="status">Loading administrator access…</p>;
  }
  if (panelState.status === "failed") {
    return <p className={styles.stateMessage} role="alert">{panelState.message}</p>;
  }

  const { access, administrators, audit } = panelState;
  return (
    <div className={styles.panel}>
      <section className={styles.permissionSummary}>
        <div>
          <h3>{access.canManageAdministrators ? "Superadmin access" : "Standard admin access"}</h3>
          <p>
            {access.canManageAdministrators
              ? "Create administrator accounts and manage their assigned permissions."
              : "This account cannot create administrators or grant permissions."}
          </p>
          {isPreview ? <p>Changes are in memory and reset when this access panel is reopened; they do not grant real access.</p> : null}
        </div>
        <span className={styles.roleBadge}>{access.actor.role}</span>
      </section>

      {access.canManageAdministrators ? (
        <form className={styles.createForm} onSubmit={submitAdministrator}>
          <h3>Create an administrator</h3>
          <div className={styles.fields}>
            <label>Name<input value={displayName} onChange={(event) => setDisplayName(event.target.value)} required maxLength={100} /></label>
            <label>Email<input value={email} onChange={(event) => setEmail(event.target.value)} type="email" required /></label>
          </div>
          <fieldset>
            <legend>Selected permissions</legend>
            <div className={styles.permissionChoices}>
              {access.grantablePermissions.map((permission) => (
                <label key={permission}>
                  <input
                    type="checkbox"
                    checked={permissions.includes(permission)}
                    onChange={() => setPermissions((current) => current.includes(permission) ? current.filter((value) => value !== permission) : [...current, permission])}
                  />
                  {readablePermission(permission)}
                </label>
              ))}
            </div>
          </fieldset>
          <button type="submit" disabled={isSubmitting}>{isSubmitting ? "Creating…" : "Create administrator"}</button>
          {formMessage ? <p role="status">{formMessage}</p> : null}
        </form>
      ) : (
        <div className={styles.deniedPanel}>
          <h3>Permission boundary</h3>
          <p>A standard admin may read only their assigned areas. Creating another admin or changing permissions requires a superadmin.</p>
        </div>
      )}

      {access.canManageAdministrators ? (
        <AdministratorAccounts administrators={administrators} grantablePermissions={access.grantablePermissions} onUpdate={updatePermissions} />
      ) : null}

      <section className={styles.auditList}>
        <h3>Administrator audit log</h3>
        {audit.length ? audit.map((event) => (
          <article key={event.id}>
            <details>
              <summary><strong>{event.actorName}</strong> <span>{event.action} · {event.outcome}</span></summary>
              <p>{event.subject}</p>
              <p><time dateTime={event.occurredAt}>{event.occurredAt}</time> · Actor ID: {event.actorId} · Event ID: {event.id}</p>
            </details>
          </article>
        )) : <p>No administrator changes have been recorded in this session.</p>}
      </section>
    </div>
  );
}
