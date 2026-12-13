# GitHub validation and test APK

Workflow: [Kobbi CI](../../.github/workflows/ci.yml).
It runs on pushes to `main`, pull requests and manual dispatch.
Builds run on GitHub-hosted runners rather than this development machine.

## Jobs

| Job | Output |
| --- | --- |
| validation | Structure, no-comments and Mermaid checks |
| api | PHP 8.5/PostgreSQL tests, JUnit results and database/migration/API-route snapshots |
| web | ESLint, Next route generation/typecheck and production build |
| mobile | ESLint, TypeScript and Jest |
| android-apk | Standalone Android APK uploaded as a workflow artifact |

Actions are pinned to verified commit revisions. The workflow has read-only
repository permissions and does not deploy or access production secrets.
Its database credentials are disposable test-only values.
The lockfile supplies pnpm's version; Node 26 matches the development runtime.
SDK components are read from the native project's Gradle settings.
The Android platform uses the exact published `androidPlatformPackage` value:
API 37 is installed as `platforms;android-37.0`, not `platforms;android-37`.
Its package identifier must not be inferred from the integer compile SDK.
Set the repository variable `KOBBI_SITE_ORIGIN` to the public web origin.
CI-only builds use the reserved `https://kobbi.test` fixture when it is unset;
configure `NEXT_PUBLIC_KOBBI_SITE_ORIGIN` separately for the deployed website.

## Backend roadmap verification

All backend tests and application builds run on GitHub. After publishing a focused
change, run **Kobbi CI** with `api_test_filter` set to a PHPUnit class or method
pattern, for example `UserCommandsTest`, to investigate that task. The value is
passed as a quoted argument through an environment variable, never shell code.
Other jobs still run; no filter is applied on pushes or pull requests.
Filters that match no tests fail rather than reporting a successful empty suite.

At every roadmap phase gate, run the workflow with the filter empty. A filtered
success is not proof that the full API suite passes. Download
`kobbi-api-validation-*` for the JUnit results, applied migrations, registered
API routes and PostgreSQL database summary. These reports are uploaded even
when tests fail, provided the preceding steps produced them.
Only disposable CI databases are migrated; this workflow never deploys migrations.
Record the successful run and tested commit before checking off a roadmap task.
New workflow changes themselves require a successful run of their published commit.

## Download and test

1. Commit and push the workflow and application changes to GitHub.
2. Open the repository's **Actions** tab and select **Kobbi CI**.
3. Select a successful run; under **Artifacts**, download `kobbi-test-apk-*`.
4. Extract the archive and install its APK on an Android device, or run
   `adb install -r app-release.apk` against a connected device/emulator.

The APK bundles JavaScript; it does not need a Metro development server.
It includes ARM64 phones and x86_64 emulators. It is built with release
bundling but the native template's debug signing, for testing only.
It is not a Play Store release. Production signing must be configured with
protected secrets and a dedicated release workflow before distribution.

The app currently uses mock authentication and catalogue data.
Installing the APK does not make checkout or backend integration operational.
An iOS archive is outside this Android test-artifact workflow.

## Native source prerequisite

The tracked Android sources must exist in the commit being built. Deleting
`apps/mobile/android` deletes the Gradle project, manifests and application
sources, not merely caches. The APK job fails explicitly when they are absent.
Restore these files from a revision containing the native project.
Gradle caches can be removed independently.

The restored Android project resolves Gradle plugins, React Native, codegen
and Hermes from the monorepo's hoisted root `node_modules`. Autolinking runs the
installed CLI from the mobile directory, not a freshly downloaded CLI.
The Bash wrapper passes JVM options as arguments without shell evaluation.
`JAVA_OPTS` and `GRADLE_OPTS` accept whitespace-separated options; use
`JAVA_TOOL_OPTIONS` or `gradle.properties` for options requiring quoted values.
The APK job verifies the APK signature, application package, bundled JavaScript
and both requested architectures before uploading the artifact.
It never reports an empty upload as success.

Workflow validation is not proof of an APK build. Only a successful GitHub
run with an uploaded APK verifies that result. New workflow files must be published before **Run workflow** can execute them.
API, web and mobile checks run independently so a native-source problem does
not conceal their results. The complete CI run still fails if any job fails.
