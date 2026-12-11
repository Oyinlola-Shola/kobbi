import { readdirSync, readFileSync, statSync } from "node:fs";
import { dirname, extname, join, relative, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import typescript from "typescript";

const repositoryRoot = resolve(dirname(fileURLToPath(import.meta.url)), "../..");
const scannedRoots = ["apps/web", "apps/mobile", "packages", "scripts"];
const ignoredDirectoryNames = new Set(["node_modules", ".next", "android", "ios", "build", "coverage", "vendor"]);
const scannedExtensions = new Set([".ts", ".tsx", ".js", ".jsx", ".mjs", ".cjs"]);
const commentTokenKinds = new Set([
  typescript.SyntaxKind.SingleLineCommentTrivia,
  typescript.SyntaxKind.MultiLineCommentTrivia,
]);

function collectSourceFiles(directoryPath) {
  return readdirSync(directoryPath).flatMap((entryName) => {
    const entryPath = join(directoryPath, entryName);

    if (statSync(entryPath).isDirectory()) {
      return ignoredDirectoryNames.has(entryName) ? [] : collectSourceFiles(entryPath);
    }

    return scannedExtensions.has(extname(entryName)) && !entryName.endsWith(".d.ts") ? [entryPath] : [];
  });
}

function findFirstCommentLine(sourceFilePath) {
  const sourceText = readFileSync(sourceFilePath, "utf8");
  const languageVariant = /\.[jt]sx$/.test(sourceFilePath) ? typescript.LanguageVariant.JSX : typescript.LanguageVariant.Standard;
  const scanner = typescript.createScanner(typescript.ScriptTarget.Latest, false, languageVariant, sourceText);

  for (let tokenKind = scanner.scan(); tokenKind !== typescript.SyntaxKind.EndOfFileToken; tokenKind = scanner.scan()) {
    if (commentTokenKinds.has(tokenKind)) {
      return sourceText.slice(0, scanner.getTokenStart()).split("\n").length;
    }
  }

  return null;
}

const filesWithComments = scannedRoots
  .flatMap((scannedRoot) => collectSourceFiles(join(repositoryRoot, scannedRoot)))
  .map((sourceFilePath) => ({ sourceFilePath, commentLine: findFirstCommentLine(sourceFilePath) }))
  .filter(({ commentLine }) => commentLine !== null);

for (const { sourceFilePath, commentLine } of filesWithComments) {
  console.log(`FAIL  ${relative(repositoryRoot, sourceFilePath)}:${commentLine}`);
}

if (filesWithComments.length > 0) {
  process.exitCode = 1;
} else {
  console.log("No comments found in TypeScript or JavaScript sources.");
}
