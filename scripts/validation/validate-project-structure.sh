#!/usr/bin/env bash
set -uo pipefail

repository_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$repository_root" || exit 1

failure_count=0

report_failure() {
  echo "FAIL: $1"
  failure_count=$((failure_count + 1))
}

require_path() {
  [[ -e "$1" ]] || report_failure "missing $1"
}

for required_path in AGENTS.md README.md .gitignore .editorconfig .env.example package.json pnpm-workspace.yaml turbo.json \
  apps/api/AGENTS.md apps/web/AGENTS.md apps/mobile/AGENTS.md \
  apps/api/.env.example apps/web/.env.example apps/mobile/.env.example \
  apps/api/public/index.php apps/api/artisan apps/api/bootstrap/app.php apps/api/bootstrap/providers.php \
  apps/web/src/app/layout.tsx apps/web/src/app/error.tsx apps/web/src/app/loading.tsx apps/web/src/app/not-found.tsx \
  "apps/web/src/app/(marketplace)/page.tsx" apps/mobile/android apps/mobile/ios apps/mobile/app.json \
  packages/api-contracts packages/shared-types packages/shared-config packages/eslint-config packages/typescript-config \
  infrastructure/index.md scripts/index.md docs/index.md \
  docs/architecture/system-overview.md docs/architecture/backend-architecture.md docs/architecture/frontend-architecture.md \
  docs/architecture/mobile-architecture.md docs/architecture/modular-monolith.md docs/architecture/cqrs-conventions.md \
  docs/architecture/naming-conventions.md docs/architecture/tenancy-architecture.md docs/architecture/service-boundaries.md \
  docs/api/api-overview.md docs/database/database-architecture.md docs/payments/payment-architecture.md \
  docs/payments/wallet-and-ledger.md docs/payments/escrow-and-settlement.md docs/tenancy/multi-store-tenancy.md \
  docs/security/security-architecture.md docs/deployment/deployment-architecture.md; do
  require_path "$required_path"
done

for diagram_name in system-architecture tenancy-relationships marketplace-discovery advertising-lifecycle single-store-checkout \
  payment-flow wallet-escrow-settlement order-fulfilment database-erd database-erd-financial database-erd-advertising \
  deployment-architecture authorization-flow media-upload-flow; do
  require_path "docs/diagrams/$diagram_name.md"
done

while IFS= read -r application_directory; do
  [[ -f "$application_directory/index.php" ]] || report_failure "missing index.php in $application_directory"
done < <(find apps/api/app -type d)

for service_directory in apps/api/app/Services/*/; do
  for marker_directory in "" commands/ queries/; do
    [[ -f "${service_directory}${marker_directory}index.php" ]] || report_failure "missing ${service_directory}${marker_directory}index.php"
  done
done

[[ -d apps/api/app/Modules ]] && report_failure "apps/api/app/Modules must not exist"

if find apps/web apps/mobile packages -name index.php -not -path '*/node_modules/*' | grep -q .; then
  report_failure "index.php markers belong only to the PHP application"
fi

grep -q '"laravel/framework": "13.46.0"' apps/api/composer.json || report_failure "laravel/framework is not pinned to 13.46.0"
grep -q '"php": "^8.5"' apps/api/composer.json || report_failure "PHP requirement is not ^8.5"
grep -q '"next": "16.5.1"' apps/web/package.json || report_failure "next is not 16.5.1"
grep -q '"react-native": "0.89.0"' apps/mobile/package.json || report_failure "react-native is not 0.89.0"

if [[ -f apps/api/composer.lock ]]; then
  locked_laravel_version="$(sed -n '/"name": "laravel\/framework"/{n;p;q}' apps/api/composer.lock | tr -d ' ",' | cut -d: -f2)"
  [[ "$locked_laravel_version" == "v13.46.0" ]] || report_failure "composer.lock has laravel/framework $locked_laravel_version"
fi

service_count="$(find apps/api/app/Services -mindepth 1 -maxdepth 1 -type d | wc -l)"
marker_count="$(find apps/api/app -name index.php | wc -l)"

maximum_lines_per_file=250

while IFS= read -r -d '' checked_file; do
  grep -Iq . "$checked_file" || continue
  line_count="$(wc -l < "$checked_file")"
  if [[ "$line_count" -gt "$maximum_lines_per_file" ]]; then
    report_failure "$checked_file has $line_count lines (maximum $maximum_lines_per_file)"
  fi
done < <(find . \( -name node_modules -o -name vendor -o -name .git -o -name .next -o -name .turbo -o -name Pods \
  -o -path ./apps/api/storage -o -path ./apps/api/bootstrap/cache -o -path '*/android/build' -o -path '*/android/app/build' -o -path '*/ios/build' \) -prune -o \
  -type f ! -name '*.lock' ! -name 'pnpm-lock.yaml' ! -name 'package-lock.json' ! -name 'project.pbxproj' -print0)

if [[ "$failure_count" -eq 0 ]]; then
  echo "Project structure valid: $service_count services, $marker_count index.php markers."
  exit 0
fi

echo "$failure_count structure check(s) failed."
exit 1
