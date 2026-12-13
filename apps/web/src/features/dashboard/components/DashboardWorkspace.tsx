"use client";

import type {
  AdministratorRole,
  DashboardCapability,
  DashboardReadModel,
  DashboardReadRequest,
  DashboardSection,
} from "@kobbi/api-contracts";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { KobbiLogo } from "@/components/ui/KobbiLogo";
import { ThemeToggle } from "@/components/ui/ThemeToggle";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { DashboardActivity } from "./DashboardActivity";
import { AdministratorAccessPanel } from "./AdministratorAccessPanel";
import { DashboardChat } from "./DashboardChat";
import { DashboardEntries } from "./DashboardEntries";
import chromeStyles from "./DashboardChrome.module.css";
import styles from "./DashboardPage.module.css";
import recordsStyles from "./DashboardRecords.module.css";
import roleSwitchStyles from "./DashboardRoleSwitch.module.css";

const roleLabels = { buyer: "Buyer space", store: "Store desk", admin: "Operations" } as const;
const buyerSections: DashboardSection[] = ["overview", "orders", "tracking", "activity", "messages"];
const storeSections: DashboardSection[] = ["overview", "orders", "catalog", "finance", "team", "appearance", "messages"];
const adminSections: DashboardSection[] = ["overview", "verification", "moderation", "disputes", "finance", "audit", "activity", "access", "messages"];

function dashboardPath(request: DashboardReadRequest, section: DashboardSection, administratorRole: AdministratorRole): string | null {
  if (request.role === "buyer" && buyerSections.includes(section)) {
    return `/account/dashboard?view=${encodeURIComponent(section)}`;
  }
  if (request.role === "store" && storeSections.includes(section)) {
    if (section === "appearance") {
      return `/seller/stores/${encodeURIComponent(request.storeSlug)}/appearance`;
    }
    return `/seller/stores/${encodeURIComponent(request.storeSlug)}/dashboard?view=${encodeURIComponent(section)}`;
  }
  if (request.role === "admin" && adminSections.includes(section)) {
    const roleQuery = catalogDataSource === "mock" && administratorRole === "superadmin" ? "&demoRole=superadmin" : "";
    return `/administration?view=${encodeURIComponent(section)}${roleQuery}`;
  }
  return null;
}

function DashboardNavigation({
  request,
  capabilities,
  administratorRole,
}: {
  request: DashboardReadRequest;
  capabilities: DashboardCapability[];
  administratorRole: AdministratorRole;
}) {
  return (
    <nav className={chromeStyles.navigation} aria-label={`${roleLabels[request.role]} sections`}>
      {capabilities.filter((capability) => capability.enabled).map((capability) => {
        const href = dashboardPath(request, capability.section, administratorRole);
        if (!href) {
          return null;
        }
        return (
          <Link
            key={capability.section}
            className={chromeStyles.navigationLink}
            href={href}
            aria-current={capability.section === request.section ? "page" : undefined}
          >
            <span className={chromeStyles.navigationMark} aria-hidden="true" />
            {capability.label}
          </Link>
        );
      })}
    </nav>
  );
}

export function DemoAdministratorRoleSelector({ role, section }: { role: AdministratorRole; section: DashboardSection }) {
  const router = useRouter();

  function changeRole(nextRole: AdministratorRole) {
    const roleQuery = nextRole === "superadmin" ? "&demoRole=superadmin" : "";
    router.push(`/administration?view=${encodeURIComponent(section)}${roleQuery}`);
  }

  return (
    <label className={roleSwitchStyles.control}>
      <span>Demo role</span>
      <select value={role} onChange={(event) => changeRole(event.target.value as AdministratorRole)}>
        <option value="admin">Standard admin</option>
        <option value="superadmin">Superadmin</option>
      </select>
    </label>
  );
}

function DashboardMetrics({ model }: { model: DashboardReadModel }) {
  return (
    <section className={styles.metrics} aria-label="Dashboard summary">
      {model.metrics.map((metric) => (
        <article className={styles.metric} key={metric.label}>
          <span className={styles.metricLabel}>{metric.label}</span>
          <strong className={styles.metricValue}>
            {metric.value.kind === "count"
              ? metric.value.count.toLocaleString("en-NG")
              : formatMinorCurrencyAmount(metric.value.amount)}
          </strong>
          <span className={styles.metricDescription}>{metric.description}</span>
        </article>
      ))}
    </section>
  );
}

export function DashboardWorkspace({
  request,
  model,
  administratorRole,
}: {
  request: DashboardReadRequest;
  model: DashboardReadModel;
  administratorRole: AdministratorRole;
}) {
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("");
  const statuses = Array.from(new Map(model.entries.map((entry) => [entry.status, entry.statusLabel])).entries());

  return (
    <div className={chromeStyles.workspace}>
      <header className={chromeStyles.topbar}>
        <Link className={chromeStyles.brand} href="/" aria-label="Kobbi home"><KobbiLogo /></Link>
        <span className={chromeStyles.roleLabel}>{roleLabels[request.role]}</span>
        {request.role === "store" ? <span className={chromeStyles.storeSlug}>{request.storeSlug}</span> : null}
        {request.role === "admin" && catalogDataSource === "mock" ? (
          <DemoAdministratorRoleSelector role={administratorRole} section={request.section} />
        ) : null}
        <ThemeToggle className={chromeStyles.themeToggle} />
      </header>
      <div className={chromeStyles.layout}>
        <aside className={chromeStyles.sidebar}>
          <p className={chromeStyles.sidebarLabel}>{roleLabels[request.role]}</p>
          <DashboardNavigation request={request} capabilities={model.capabilities} administratorRole={administratorRole} />
          <Link className={chromeStyles.marketplaceLink} href="/">Browse the marketplace</Link>
        </aside>
        <main className={styles.main}>
          {model.dataMode === "demo" ? (
            <p className={styles.demoNotice}><strong>Demo data</strong><span>Sample records only. Changes stay inside the demo workspace.</span></p>
          ) : null}
          <div className={styles.pageHeading}>
            <div>
              <p className={styles.pageContext}>{roleLabels[request.role]}</p>
              <h1>{model.heading}</h1>
              <p className={styles.pageDescription}>{model.description}</p>
            </div>
          </div>
          <DashboardMetrics model={model} />
          {request.section === "activity" && (request.role === "buyer" || request.role === "admin") ? (
            <DashboardActivity role={request.role} administratorRole={administratorRole} />
          ) : request.section === "messages" ? (
            <section className={recordsStyles.records}>
              <DashboardChat dashboardRole={request.role} administratorRole={administratorRole} storeSlug={request.role === "store" ? request.storeSlug : undefined} />
            </section>
          ) : request.role === "admin" && request.section === "access" ? (
            <section className={recordsStyles.records}>
              <div className={recordsStyles.recordsHeading}>
                <div><h2>Administrator access</h2><p>Permission management and audit history.</p></div>
              </div>
              <AdministratorAccessPanel role={administratorRole} />
            </section>
          ) : (
            <section className={recordsStyles.records} aria-labelledby="dashboard-records-heading">
              <div className={recordsStyles.recordsHeading}>
                <div>
                  <h2 id="dashboard-records-heading">{request.section === "overview" ? "Recent activity" : model.heading}</h2>
                  <p>Search, filter by status, or open a row to inspect details.</p>
                </div>
                <div className={recordsStyles.filters}>
                  <label className={recordsStyles.filterControl}>
                    <span className="visually-hidden">Search records</span>
                    <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search records" type="search" />
                  </label>
                  <label className={recordsStyles.filterControl}>
                    <span className="visually-hidden">Filter by status</span>
                    <select value={status} onChange={(event) => setStatus(event.target.value)}>
                      <option value="">All statuses</option>
                      {statuses.map(([value, label]) => <option value={value} key={value}>{label}</option>)}
                    </select>
                  </label>
                </div>
              </div>
              <DashboardEntries entries={model.entries} search={search} status={status} />
            </section>
          )}
          <p className={recordsStyles.accessNote}>The service checks account access and returns only records this account may read.</p>
        </main>
      </div>
    </div>
  );
}
