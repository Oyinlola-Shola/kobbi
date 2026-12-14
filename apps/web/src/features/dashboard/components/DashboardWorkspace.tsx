"use client";

import type {
  AdministratorRole,
  DashboardCapability,
  DashboardReadModel,
  DashboardReadRequest,
  DashboardSection,
} from "@kobbi/api-contracts";
import Link from "next/link";
import { catalogDataSource } from "@/config/apiConfiguration";
import { adminDashboardSections, buyerDashboardSections, dashboardRoleLabels, storeDashboardSections } from "../constants/dashboardNavigation";
import { KobbiLogo } from "@/components/ui/KobbiLogo";
import { ThemeToggle } from "@/components/ui/ThemeToggle";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { DashboardActivity } from "./DashboardActivity";
import { AdministratorAccessPanel } from "./AdministratorAccessPanel";
import { DashboardChat } from "./DashboardChat";
import { DashboardRecords } from "./DashboardRecords";
import chromeStyles from "./DashboardChrome.module.css";
import styles from "./DashboardPage.module.css";
import recordsStyles from "./DashboardRecords.module.css";

function dashboardPath(request: DashboardReadRequest, section: DashboardSection, administratorRole: AdministratorRole): string | null {
  if (request.role === "buyer" && buyerDashboardSections.includes(section)) {
    return `/account/dashboard?view=${encodeURIComponent(section)}`;
  }
  if (request.role === "store" && storeDashboardSections.includes(section)) {
    if (section === "appearance") {
      return `/seller/stores/${encodeURIComponent(request.storeSlug)}/appearance`;
    }
    return `/seller/stores/${encodeURIComponent(request.storeSlug)}/dashboard?view=${encodeURIComponent(section)}`;
  }
  if (request.role === "admin" && adminDashboardSections.includes(section)) {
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
    <nav className={chromeStyles.navigation} aria-label={`${dashboardRoleLabels[request.role]} sections`}>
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
  conversationId,
}: {
  request: DashboardReadRequest;
  model: DashboardReadModel;
  administratorRole: AdministratorRole;
  conversationId?: string;
}) {
  return (
    <div className={chromeStyles.workspace}>
      <header className={chromeStyles.topbar}>
        <Link className={chromeStyles.brand} href="/" aria-label="Kobbi home"><KobbiLogo /></Link>
        <span className={chromeStyles.roleLabel}>{dashboardRoleLabels[request.role]}</span>
        {request.role === "store" ? <span className={chromeStyles.storeSlug}>{request.storeSlug}</span> : null}
        {request.role === "admin" ? <ThemeToggle className={chromeStyles.themeToggle} /> : null}
      </header>
      <div className={chromeStyles.layout}>
        <aside className={chromeStyles.sidebar}>
          <p className={chromeStyles.sidebarLabel}>{dashboardRoleLabels[request.role]}</p>
          <DashboardNavigation request={request} capabilities={model.capabilities} administratorRole={administratorRole} />
          <div className={chromeStyles.workspaceLinks}>
            <Link href="/">Browse the marketplace</Link>
            {request.role === "admin" ? <Link href="/account/dashboard">Buyer dashboard</Link> : null}
          </div>
        </aside>
        <main className={styles.main}>
          {model.dataMode === "demo" ? (
            <p className={styles.demoNotice}><strong>Preview environment</strong><span>Records are examples, not live operations. Preview changes are temporary.</span></p>
          ) : null}
          <div className={styles.pageHeading}>
            <div>
              <p className={styles.pageContext}>{dashboardRoleLabels[request.role]}</p>
              <h1>{model.heading}</h1>
              <p className={styles.pageDescription}>{request.role === "admin" && model.dataMode === "demo"
                ? request.section === "access" ? "Manage preview administrator accounts and permissions." : model.description.replaceAll("demo", "preview").replaceAll("Demo", "Preview")
                : model.description}</p>
            </div>
          </div>
          <DashboardMetrics model={model} />
          {request.role === "admin" && request.section === "overview" ? (
            <section className={styles.quickLinks} aria-labelledby="admin-sections-heading">
              <h2 id="admin-sections-heading">Workspace sections</h2>
              <p>Open an available area to inspect its records.</p>
              <div>{model.capabilities.filter((capability) => capability.enabled && capability.section !== "overview").map((capability) => {
                const href = dashboardPath(request, capability.section, administratorRole);
                return href ? <Link key={capability.section} href={href}>{capability.label} <span aria-hidden="true">→</span></Link> : null;
              })}</div>
            </section>
          ) : null}
          {request.section === "activity" && (request.role === "buyer" || request.role === "admin") ? (
            <DashboardActivity />
          ) : request.section === "messages" ? (
            <section className={recordsStyles.records}>
              <DashboardChat key={`${request.role}:${conversationId ?? ""}`} dashboardRole={request.role} administratorRole={administratorRole} storeSlug={request.role === "store" ? request.storeSlug : undefined} conversationId={conversationId} />
            </section>
          ) : request.role === "admin" && request.section === "access" ? (
            <section className={recordsStyles.records}>
              <div className={recordsStyles.recordsHeading}>
                <div><h2>Administrator access</h2><p>Permission management and audit history.</p></div>
              </div>
              <AdministratorAccessPanel />
            </section>
          ) : (
            <DashboardRecords key={`${request.role}:${request.section}`} request={request} model={model} />
          )}
          <p className={recordsStyles.accessNote}>Available sections depend on the access returned by the service.</p>
        </main>
      </div>
    </div>
  );
}
