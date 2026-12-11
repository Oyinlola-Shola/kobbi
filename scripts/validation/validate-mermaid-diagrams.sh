#!/usr/bin/env bash
set -uo pipefail

repository_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
mermaid_cli_command="${MERMAID_CLI_COMMAND:-npx --yes @mermaid-js/mermaid-cli}"
rendered_output_directory="$(mktemp -d)"
trap 'rm -rf "$rendered_output_directory"' EXIT

failure_count=0
diagram_count=0

for diagram_file in "$repository_root"/docs/diagrams/*.mmd; do
  diagram_count=$((diagram_count + 1))
  diagram_name="$(basename "$diagram_file" .mmd)"

  if $mermaid_cli_command --quiet --input "$diagram_file" --output "$rendered_output_directory/$diagram_name.svg" >"$rendered_output_directory/$diagram_name.log" 2>&1; then
    echo "OK    $diagram_name"
  else
    echo "FAIL  $diagram_name"
    sed 's/^/      /' "$rendered_output_directory/$diagram_name.log"
    failure_count=$((failure_count + 1))
  fi
done

echo "$((diagram_count - failure_count))/$diagram_count diagrams rendered."
[[ "$failure_count" -eq 0 ]]
