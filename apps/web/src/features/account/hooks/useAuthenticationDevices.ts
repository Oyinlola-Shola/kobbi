"use client";

import type { AuthenticationDevices } from "@kobbi/api-contracts";
import { useEffect, useState } from "react";
import { listAuthenticationDevices, revokeAuthenticationDevice } from "@/services/authenticationApi";

export type DeviceKind = "sessions" | "tokens";

export function useAuthenticationDevices() {
  const [devices, setDevices] = useState<AuthenticationDevices | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [revokingDeviceIdentifier, setRevokingDeviceIdentifier] = useState<string | null>(null);

  useEffect(() => {
    let isCurrent = true;
    listAuthenticationDevices()
      .then((loadedDevices) => isCurrent && setDevices(loadedDevices))
      .catch(() => isCurrent && setErrorMessage("We couldn’t load your devices. Please refresh to try again."));
    return () => {
      isCurrent = false;
    };
  }, []);

  async function revokeDevice(deviceKind: DeviceKind, deviceIdentifier: string) {
    setErrorMessage(null);
    setRevokingDeviceIdentifier(deviceIdentifier);
    try {
      await revokeAuthenticationDevice(deviceKind, deviceIdentifier);
      setDevices(await listAuthenticationDevices());
    } catch {
      setErrorMessage("We couldn’t sign out that device. Please try again.");
    } finally {
      setRevokingDeviceIdentifier(null);
    }
  }

  return { devices, errorMessage, revokingDeviceIdentifier, revokeDevice };
}
