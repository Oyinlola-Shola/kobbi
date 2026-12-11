# Scripts

| Script | Purpose |
| --- | --- |
| `development/create-api-service.sh <ServiceName>` | Creates `apps/api/app/Services/<ServiceName>` with `commands/` and `queries/` and their `index.php` markers |
| `validation/validate-project-structure.sh` | Checks required files, directories, markers, and versions (`pnpm validate:structure`) |
| `validation/validate-mermaid-diagrams.sh` | Renders every diagram with Mermaid CLI to prove it parses (`pnpm validate:diagrams`). Mermaid CLI needs a Chromium build; to use an existing one, set `MERMAID_CLI_COMMAND="npx --yes @mermaid-js/mermaid-cli -p puppeteer-config.json"` with `{"executablePath": "<path to chrome>"}` in that file |
| `validation/validate-no-comments.mjs` | Fails when TypeScript or JavaScript sources contain comments (`pnpm validate:comments`); PHP is checked by the API architecture test |
| `deployment/` | Deployment scripts (none yet; see `docs/deployment/deployment-architecture.md`) |
