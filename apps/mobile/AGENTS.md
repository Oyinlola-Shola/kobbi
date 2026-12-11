# AGENTS.md: Kobbi mobile (React Native)

The root `AGENTS.md` rules apply here too. This file adds the mobile-specific rules.

## Stack

- React Native `0.89.0` with React `19.3.0`, scaffolded with the React Native Community CLI. This is not Expo: Expo SDK support for React Native 0.89 was not confirmed.
- TypeScript, using `@react-native/typescript-config`.
- Jest with `@react-native/jest-preset`.

## Rules

- `index.js` registers `App.tsx`, which renders `src/app/KobbiApplication.tsx`. Navigation, providers, and route definitions live in `src/app/`.
- Feature code lives in `src/features/<feature>/`. Reusable components live in `src/components/`.
- Use the same API (`/api/v1`) and contracts (`@kobbi/api-contracts`) as the web app. Do not duplicate checkout, pricing, discount, escrow, wallet, or permission logic on the device.
- Store authentication tokens only in Keychain or Keystore-backed secure storage, never in AsyncStorage.
- Upload media with the signed upload flow (`docs/diagrams/media-upload-flow.mmd`).
- Environment configuration (`.env.example`) needs a build-time configuration library. The choice is pending: until one is selected, do not hardcode API origins in source files.
- No comments of any kind in source files.
- No file over 250 lines (`pnpm validate:structure`).

## Commands

```bash
pnpm --filter @kobbi/mobile start
pnpm --filter @kobbi/mobile android
pnpm --filter @kobbi/mobile ios
pnpm --filter @kobbi/mobile typecheck
pnpm --filter @kobbi/mobile test
```

Architecture: `docs/architecture/mobile-architecture.md`.
