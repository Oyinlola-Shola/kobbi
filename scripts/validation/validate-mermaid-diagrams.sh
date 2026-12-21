#!/usr/bin/env bash
set -uo pipefail
shopt -s nullglob

repository_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
mermaid_cli_command="${MERMAID_CLI_COMMAND:-npx --yes @mermaid-js/mermaid-cli}"
rendered_output_directory="$(mktemp -d)"
trap 'rm -rf "$rendered_output_directory"' EXIT

failure_count=0
diagram_count=0

diagram_files=("$repository_root"/docs/diagrams/*.md)

if [[ ${#diagram_files[@]} -eq 0 ]]; then
  echo "FAIL  No Markdown diagrams found."
  exit 1
fi

for diagram_file in "${diagram_files[@]}"; do
  diagram_count=$((diagram_count + 1))
  diagram_name="$(basename "$diagram_file" .md)"
  diagram_source="$rendered_output_directory/$diagram_name.mmd"

  if ! awk '
    !inside && !closed && /^# / { next }
    !inside && !closed && $0 == "" { next }
    !inside && !closed && $0 == "```mermaid" { inside = 1; next }
    inside && $0 == "```" { inside = 0; closed = 1; next }
    inside { print; next }
    closed && !/^```/ { next }
    { invalid = 1 }
    END { if (!closed || inside || invalid || NR < 3) exit 1 }
  ' "$diagram_file" >"$diagram_source"; then
    echo "FAIL  $diagram_name: expected one fenced Mermaid diagram."
    failure_count=$((failure_count + 1))
    continue
  fi

  if $mermaid_cli_command --quiet --input "$diagram_source" --output "$rendered_output_directory/$diagram_name.svg" >"$rendered_output_directory/$diagram_name.log" 2>&1; then
    echo "OK    $diagram_name"
  else
    echo "FAIL  $diagram_name"
    sed 's/^/      /' "$rendered_output_directory/$diagram_name.log"
    failure_count=$((failure_count + 1))
  fi
done

echo "$((diagram_count - failure_count))/$diagram_count diagrams rendered."
[[ "$failure_count" -eq 0 ]]
