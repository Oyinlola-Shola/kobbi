# Mobile architecture (React Native)

Location: `apps/mobile`. Stack: React Native 0.89.0 (React Native Community CLI template), TypeScript, React 19.3.

## Tooling decision

The app was scaffolded with `@react-native-community/cli init --version 0.89.0`. Expo was not used, because Expo SDK compatibility with React Native 0.89.0 was not confirmed when the project was bootstrapped. Before adopting Expo modules, confirm that the Expo SDK officially supports the installed React Native version.

## Principles

- Use the same API (`/api/v1`) and the same contracts (`@kobbi/api-contracts`) as the web app.
- Do not put checkout, pricing, discount, escrow, wallet, or permission logic on the device. Screens display what the API returns.
- Store authentication tokens (Sanctum personal access tokens) only in secure platform storage (Keychain or Keystore). Never use AsyncStorage for tokens.

## Structure

```
src/
├── app/
│   ├── navigation/      navigators (tabs, stacks)
│   ├── providers/       app-level providers (session, query cache)
│   └── routes/          route names and parameter types
├── components/          ui, layouts, marketplace, products, stores, cart, checkout, wallet, shared
├── features/<feature>/  authentication, users, marketplace, stores, products, discovery, carts,
│                        checkout, orders, payments, wallets, advertising, notifications, account
├── services/            API client
├── hooks/, lib/, types/, constants/, config/, utils/, assets/, styles/
```

`App.tsx` at the project root stays the React Native entry component and delegates to `src/app`.

## Testing

The template's Jest setup (`jest.config.js`, `__tests__/App.test.tsx`) is kept. Feature tests go in `__tests__` folders next to features.

## Media uploads

Use the signed upload flow in [media-upload-flow.mmd](../diagrams/media-upload-flow.mmd). The app requests an upload URL from the API, uploads directly to R2, then calls the completion endpoint.
