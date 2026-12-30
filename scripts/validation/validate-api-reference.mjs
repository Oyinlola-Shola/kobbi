import { execFileSync } from "node:child_process";
import { existsSync, readFileSync, readdirSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "../..");
const documentation = join(root, "docs/api");
const files = readdirSync(documentation).filter((name) => /^endpoint-reference-\d+\.md$/.test(name));
const documented = new Set();
const errors = [];

for (const file of files) {
  const source = readFileSync(join(documentation, file), "utf8");
  for (const line of source.split("\n")) {
    const row = line.match(/^\| (GET(?:\\\|HEAD)?|POST|PATCH|PUT|DELETE) `([^`]+)` \|/);
    if (row) {
      documented.add(`${row[1].replaceAll("\\", "").split("|")[0]} ${row[2]}`);
    }
    for (const link of line.matchAll(/\]\((\.\.\/\.\.\/apps\/[^)]+)\)/g)) {
      if (!existsSync(resolve(documentation, link[1]))) {
        errors.push(`${file}: missing ${link[1]}`);
      }
    }
  }
}

const output = execFileSync("php", ["artisan", "route:list", "--path=api/v1", "--json"], {
  cwd: join(root, "apps/api"),
  encoding: "utf8",
});
const routes = JSON.parse(output);
const registered = new Set();

for (const route of routes) {
  const method = route.method.split("|")[0];
  const path = "/" + route.uri.replace(/^api\/v1\/?/, "");
  registered.add(`${method} ${path}`);
}

for (const route of registered) {
  if (!documented.has(route)) errors.push(`Missing endpoint reference: ${route}`);
}

for (const route of documented) {
  if (!registered.has(route)) errors.push(`Unregistered endpoint reference: ${route}`);
}

if (errors.length) {
  process.stderr.write(errors.join("\n") + "\n");
  process.exitCode = 1;
} else {
  process.stdout.write(`Validated ${registered.size} API endpoint references.\n`);
}
