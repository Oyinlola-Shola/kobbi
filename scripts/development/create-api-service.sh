#!/usr/bin/env bash
set -euo pipefail

service_name="${1:-}"

if [[ ! "$service_name" =~ ^[A-Z][A-Za-z]+$ ]]; then
  echo "Usage: $0 <PascalCaseServiceName>" >&2
  exit 1
fi

repository_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
service_directory="$repository_root/apps/api/app/Services/$service_name"

if [[ -e "$service_directory" ]]; then
  echo "Service $service_name already exists." >&2
  exit 1
fi

for directory in "$service_directory" "$service_directory/commands" "$service_directory/queries"; do
  mkdir -p "$directory"
  printf '<?php\n\ndeclare(strict_types=1);\n' > "$directory/index.php"
done

echo "Created $service_directory"
