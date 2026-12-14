"use client";

import type { ActivityEvent, AdministrationPermission, AdministratorAccount } from "@kobbi/api-contracts";
import { useEffect, useMemo, useState, type FormEvent } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { createAdministratorManagementApi } from "../api/administratorManagementApi";
import { readDashboardRequestErrorMessage } from "../errors";
import styles from "./AdministratorAccessPanel.module.css";

type PanelState =
  | { status: "loaded"; access: Awaited<ReturnType<ReturnType<typeof createAdministratorManagementApi>["getAccess"]>>; administrators: AdministratorAccount[]; audit: ActivityEvent[] }
  | { status: "failed"; message: string }
  | null;

function readablePermission(permission: AdministrationPermission): string {
  return permission.split(".").map((part) => part.replaceAll("_", " ")).join(" · ");
}

export function AdministratorAccessPanel() {
  const api = useMemo(() => createAdministratorManagementApi(), []);
  const [panelState, setPanelState] = useState<PanelState>(null);
  const [displayName, setDisplayName] = useState("");
  const [email, setEmail] = useState("");
  const [permissions, setPermissions] = useState<AdministrationPermission[]>(["stores.view", "support.reply"]);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [formMessage, setFormMessage] = useState("");
  const isDemo = catalogDataSource === "mock";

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
      const [administrators, audit] = await Promise.all([api.listAdministrators(), api.getAuditLog()]);
      setPanelState((current) => current?.status === "loaded" ? { ...current, administrators, audit } : current);
      setDisplayName("");
      setEmail("");
      setFormMessage(`${created.displayName} was added with ${created.permissions.length} selected permissions.`);
    } catch (error) {
      setFormMessage(readDashboardRequestErrorMessage(error, "The administrator access view could not load."));
    } finally {
      setIsSubmitting(false);
    }
  }

  async function tryRestrictedDemoAction() {
    setFormMessage("");
    try {
      await api.listAdministrators();
      setFormMessage("The service allowed this request.");
    } catch (error) {
      const audit = await api.getAuditLog().catch(() => []);
      setPanelState((current) => current?.status === "loaded" ? { ...current, audit } : current);
      setFormMessage(readDashboardRequestErrorMessage(error, "The administrator access view could not load."));
    }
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
              ? "Create administrator accounts with only the permissions they need."
              : "This account cannot create administrators or grant permissions. The service enforces this boundary."}
          </p>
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
          {isDemo ? <button type="button" onClick={tryRestrictedDemoAction}>Try restricted action in demo</button> : null}
          {formMessage ? <p role="status">{formMessage}</p> : null}
        </div>
      )}

      {access.canManageAdministrators ? (
        <section className={styles.accountList}>
          <h3>Administrator accounts</h3>
          {administrators.map((administrator) => (
            <article key={administrator.id}>
              <div><strong>{administrator.displayName}</strong><span>{administrator.email}</span></div>
              <p>{administrator.role} · {administrator.permissions.map(readablePermission).join(", ") || "No permissions"}</p>
            </article>
          ))}
        </section>
      ) : null}

      <section className={styles.auditList}>
        <h3>Administrator audit log</h3>
        {audit.length ? audit.map((event) => (
          <article key={event.id}>
            <strong>{event.actorName}</strong>
            <span>{event.action} · {event.outcome}</span>
            <p>{event.subject}</p>
          </article>
        )) : <p>No administrator changes have been recorded in this demo session.</p>}
      </section>
    </div>
  );
}
