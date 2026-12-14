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
│   ├── KobbiApplication.tsx  onboarding gate, then the tab navigator
│   ├── navigation/           navigation state, tab bar, stacks, route-to-screen map
│   ├── providers/            catalog API, authentication session, cart line store
│   └── routes/               route definitions and web link mapping
├── components/               ui (buttons, fields, icons, wordmark), layouts, products, stores, marketplace, shared (EmptyState, ErrorScreen)
├── features/<feature>/       onboarding, authentication, marketplace, discovery, stores, products, carts, account, dashboard, communication
├── hooks/                    useCatalogQuery
├── styles/                   colour palettes, design tokens, useKobbiTheme
└── utils/                    display formatting and colour contrast
```

`App.tsx` at the project root stays the React Native entry component and delegates to `src/app`.

## Navigation

React Navigation needs native modules (`react-native-screens`), and this repository cannot build native apps yet. `src/app/navigation` therefore holds a small navigator written with core React Native only:

- A reducer (`navigationState.ts`) keeps one stack per tab: Home, Explore, Search, Cart, and Account. Actions are push, replace, pop, switch tab, and pop to root. Pushing a tab's root route (for example Cart from "Buy now") switches to that tab.
- `StackNavigator` slides pushed screens in with an `Animated` spring and slides popped screens out before removing them. Hidden screens are excluded from accessibility.
- `BottomTabBar` shows Home, Explore and Account. Search and Cart retain internal navigation stacks but are accessed from screen shortcuts, not the dock. The cart badge caps at `99+` visually and announces the full count. The dock hides for the keyboard and removes listeners on unmount. Tapping the active tab pops it to its root.
- Android's hardware back button pops the active stack, then returns to Home, then exits.
- `routeFromHref` maps the web-style links the API returns (`/categories/home`, `/stores/{store}`, `/{store}/{product}`, `/deals`) to mobile routes. Unknown links open the not-found screen.

Replace it with React Navigation once native builds are set up. Screens only use `useKobbiNavigation()`, so the swap stays inside `src/app/navigation`.

Buyer, seller and platform administration workspaces enter through Account rather than adding buyer tabs. Their full scope is in [Dashboard and launch-readiness plan](../design/dashboard-plan.md); communication and role boundaries are in [Communication architecture](communication-architecture.md).

## Screens

| Screen | Feature | Data |
| --- | --- | --- |
| Onboarding (three swipeable pages with illustrations drawn from views) | `onboarding` | none |
| Sign in, Create account | `authentication` | `AuthenticationService` |
| Home: category rail, hero carousel, trending stores, category switcher, category stores, spotlight, curated collections | `marketplace` | `getHomeFeed`, `listMarketplaceCategories` |
| Deals | `marketplace` | `listDeals` |
| Explore, Category | `discovery` | paginated `ExploreFeedApi`, `listMarketplaceCategories`, `getCategoryPage` |
| Search with rotating hints | `discovery` | `searchSuggestions` |
| Store, themed by the store's template and colour theme, with Customize for its owner | `stores` | `getStore`, `listStoreProducts`, `getEditableStoreAppearance` |
| Store appearance (owner only) | `stores` | `getEditableStoreAppearance`, `getStore`, `listStoreProducts`, `listMarketplaceCategories`, `updateStoreAppearance` |
| Product | `products` | `getProductPage` |
| Cart, one card per store | `carts` | `priceStoreCarts` |
| Account, Orders, Saved items | `account` | session only |
| Buyer, seller and admin/superadmin workspaces | `dashboard` | `DashboardApi`, `AdministratorManagementApi` |
| Activity, conversation list and named chat | `communication` | `CommunicationApi` |

Every data screen has a skeleton, an empty state (`EmptyState`), and an error state (`ErrorScreen`: offline, server error, or not found, with retry). Light and dark mode follow the system through `useKobbiTheme`. Store pages use the template colours from `@kobbi/mock-catalog` in both modes, as on the web.

## Data layer

Screens never import mock data. They read through a `KobbiCatalogApi` (`@kobbi/api-contracts`) from `CatalogApiProvider`, using `useCatalogQuery`. Today `KobbiApplicationProviders` creates it with `createMockCatalogApi()` from `@kobbi/mock-catalog`, which web and mobile share. The mock keeps saved store appearances in memory, and `markCatalogChanged` makes open store screens reload after a seller saves.

To switch to the real endpoints, add an HTTP adapter that implements `KobbiCatalogApi` with `catalogEndpoints` against `/api/v1`, and pass it to the provider. The API origin must come from the build-time configuration library that is still to be chosen, so no origin is hardcoded.

Dashboard, administrator and communication HTTP adapters already exist in
`features/dashboard/api/createHttpWorkspaceApis.ts`. Supply a configured HTTPS
origin, a secure token-provider callback and, optionally, an authenticated event
transport. Inject the complete adapters through `workspaceApis`; HTTP mode
does not enable demo role selectors or fall back to fixtures on errors.
Without an event transport, live subscriptions are absent and messages use
explicit refresh. See [mobile README](../../apps/mobile/README.md).

Cart lines live in an in-memory store (`features/carts/api/cartLineStore.ts`) read with `useSyncExternalStore`. The API prices them (`priceStoreCarts`); the device never computes prices or subtotals. Search hints (`mockSearchHints`), the default store query, the template definitions, and the colour themes are imported from `@kobbi/mock-catalog`, like the web app does.

Metro watches the repository root and resolves `node_modules` from the app and the root, so the workspace packages (which export TypeScript source) bundle directly. Jest maps them to their source files.

## Explore and privacy

The Explore screen uses a virtualized, paginated product feed. The demo adapter
ranks stores followed in the current session above others, then uses explicitly
submitted searches. Store and product follow buttons share the same in-memory
state, reset when the signed-in account changes. Search interests can be cleared.
This is a demo only: follows and searches do not persist or cross devices.
No microphone, private message or conversation content is used for ranking.
`ExploreFeedApi` is injectable; HTTP mode does not silently fall back to fixtures
when no feed adapter is configured. The feed endpoint, durable follows, consent,
and production ranking need backend implementation before release.

## Store themes and owner-only editing

A store's appearance is `{ themeTemplate, colorTheme }`. `features/stores/api/storeThemeStyle.ts` combines the template's layout, typography, and radii with the plain hex colours from `resolveStoreThemeColors(appearance)` (`@kobbi/mock-catalog`), so the device does no colour maths of its own.

Only the store owner can edit. The Store appearance screen loads the appearance through `getEditableStoreAppearance`. A 401 shows a sign-in prompt, and a 403 shows "Only the store owner can change its theme". A rejected save shows the same 403 message. While signed out, the app shows the sign-in prompt without calling the API, because the request needs a token. On a store page, the Customize button appears only when `getEditableStoreAppearance` succeeds for the signed-in user. The mock rejects with 403 unless the store is in `mockSignedInSellerStoreSlugs`, and the mock sign-in returns the same stores as the user's managed stores, which the Account tab lists.

The editor keeps the template gallery and a live preview, and offers colour themes in two groups: "Recommended for {category}", using `listStoreColorThemesForCategory` with the store's main category (the most common `categorySlug` among its products), then "All themes", each with its name and mood.

## Onboarding

The three onboarding pages show on every launch, because "has seen onboarding" is kept in React state. Persisting it needs a storage library (for example MMKV or AsyncStorage for this non-secret flag), which needs a native build.

## Authentication

`features/authentication/api/authenticationService.ts` defines `signIn` (a `MobileTokenRequest` for `POST /auth/token`) and `register` (a `RegistrationRequest` for `POST /auth/register`). The provider uses `createMockAuthenticationService`, which resolves after a short delay and returns a demo session that manages one store, so the seller entry can be tried. It does not create or store a token. Registration does not sign the user in, matching the API.

The real adapter must store the token only in Keychain or Keystore, which needs a secure storage library and a native build. The Turnstile token is sent as an empty string for now: a Turnstile solution for mobile (a web view challenge or a mobile-specific verification) is still pending. Form validation on the device is for user experience only; the API stays the authority.

## Testing

Jest uses `@react-native/jest-preset` with `jest.setup.js` (the safe area mock) and maps the workspace packages to their source. `__tests__/App.test.tsx` covers onboarding and tab navigation. Feature tests go in `__tests__` folders next to features, and render screens through `testing/renderWithKobbiProviders.tsx` with a fresh mock catalog, an instant mock authentication service, and a fresh cart store.

## Media uploads

Use the signed upload flow in [media-upload-flow.md](../diagrams/media-upload-flow.md). The app requests an upload URL from the API, uploads directly to R2, then calls the completion endpoint.
