"use client";

import type { AdministrationPermission, AdministratorAccount } from "@kobbi/api-contracts";
import { useState, type FormEvent } from "react";
import { readDashboardRequestErrorMessage } from "../errors";
import styles from "./AdministratorAccessPanel.module.css";

export function readablePermission(permission: AdministrationPermission): string {
  return permission.split(".").map((part) => part.replaceAll("_", " ")).join(" · ");
}

export function AdministratorAccounts({ administrators, grantablePermissions, onUpdate }: {
  administrators: AdministratorAccount[];
  grantablePermissions: AdministrationPermission[];
  onUpdate: (id: string, permissions: AdministrationPermission[]) => Promise<string>;
}) {
  return (
    <section className={styles.accountList}>
      <h3>Administrator accounts</h3>
      {administrators.length ? administrators.map((administrator) => (
        <AdministratorAccountRow key={administrator.id} administrator={administrator} grantablePermissions={grantablePermissions} onUpdate={onUpdate} />
      )) : <p>No administrator accounts are available.</p>}
      <p>Removing accounts or changing superadmin access is not available here.</p>
    </section>
  );
}

function AdministratorAccountRow({ administrator, grantablePermissions, onUpdate }: {
  administrator: AdministratorAccount;
  grantablePermissions: AdministrationPermission[];
  onUpdate: (id: string, permissions: AdministrationPermission[]) => Promise<string>;
}) {
  const [selected, setSelected] = useState(administrator.permissions);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState("");
  const hasUneditablePermissions = administrator.permissions.some((permission) => !grantablePermissions.includes(permission));

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setMessage("");
    try {
      setMessage(await onUpdate(administrator.id, selected));
    } catch (error) {
      setMessage(readDashboardRequestErrorMessage(error, "Permissions could not be updated."));
    } finally {
      setSaving(false);
    }
  }

  return (
    <article>
      <details>
        <summary><strong>{administrator.displayName}</strong> · {administrator.email} · {administrator.role}</summary>
        <p>Current permissions: {administrator.permissions.map(readablePermission).join(", ") || "None"}</p>
        {administrator.role === "superadmin" ? <p>Superadmin permissions cannot be changed here.</p> : hasUneditablePermissions ? (
          <p>Permissions cannot be edited here because some existing permissions are not grantable by this account.</p>
        ) : (
          <form className={styles.editForm} onSubmit={submit}>
            <fieldset disabled={saving}>
              <legend>Edit permissions</legend>
              <div className={styles.permissionChoices}>
                {grantablePermissions.map((permission) => (
                  <label key={permission}>
                    <input type="checkbox" checked={selected.includes(permission)} onChange={() => setSelected((current) =>
                      current.includes(permission) ? current.filter((value) => value !== permission) : [...current, permission])} />
                    {readablePermission(permission)}
                  </label>
                ))}
              </div>
            </fieldset>
            <button type="submit" disabled={saving}>{saving ? "Saving…" : "Save permissions"}</button>
            {message ? <p role="status">{message}</p> : null}
          </form>
        )}
      </details>
    </article>
  );
}
