"use client";

import { EmptyState } from "@/components/ui/EmptyState";
import { type DeviceKind, useAuthenticationDevices } from "../hooks/useAuthenticationDevices";
import styles from "./AccountPages.module.css";

type DeviceRow = { kind: DeviceKind; identifier: string; name: string; detail: string; isCurrent: boolean };

const dateFormatter = new Intl.DateTimeFormat("en-NG", { dateStyle: "medium", timeStyle: "short" });

function describeActivity(label: string, isoDateTime: string | null): string {
  return isoDateTime ? `${label} ${dateFormatter.format(new Date(isoDateTime))}` : "Not used yet";
}

export function AuthenticationDeviceList() {
  const { devices, errorMessage, revokingDeviceIdentifier, revokeDevice } = useAuthenticationDevices();
  if (!devices && !errorMessage) {
    return <div className={styles.loadingCard} role="status" aria-label="Loading devices" />;
  }
  const deviceRows: DeviceRow[] = [
    ...(devices?.sessions ?? []).map((session) => ({
      kind: "sessions" as const,
      identifier: session.id,
      name: session.userAgent ?? "Web browser",
      detail: describeActivity("Last active", session.lastActiveAt),
      isCurrent: session.current,
    })),
    ...(devices?.tokens ?? []).map((token) => ({
      kind: "tokens" as const,
      identifier: token.id,
      name: token.name,
      detail: describeActivity("Last used", token.lastUsedAt),
      isCurrent: token.current,
    })),
  ];
  return (
    <section className={styles.panelCard} aria-label="Devices">
      {errorMessage ? <p className={styles.errorMessage} role="alert">{errorMessage}</p> : null}
      {devices && deviceRows.length === 0 ? (
        <EmptyState illustration="search" title="No signed-in devices" body="There are no active browser sessions or app sign-ins on your account." size="compact" />
      ) : null}
      <ul className={styles.deviceList}>
        {deviceRows.map((deviceRow) => (
          <li key={`${deviceRow.kind}-${deviceRow.identifier}`} className={styles.deviceRow}>
            <div>
              <p className={styles.deviceName}>
                {deviceRow.name}
                {deviceRow.isCurrent ? <span className={styles.currentDeviceLabel}>This device</span> : null}
              </p>
              <p className={styles.deviceMeta}>{deviceRow.detail}</p>
            </div>
            {deviceRow.isCurrent ? null : (
              <button
                type="button"
                className={styles.secondaryButton}
                onClick={() => void revokeDevice(deviceRow.kind, deviceRow.identifier)}
                aria-busy={revokingDeviceIdentifier === deviceRow.identifier}
                aria-label={`Sign out ${deviceRow.name}`}
              >
                {revokingDeviceIdentifier === deviceRow.identifier ? "Signing out…" : "Sign out"}
              </button>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}
