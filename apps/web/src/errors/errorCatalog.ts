export type ErrorKind = "400" | "401" | "403" | "404" | "408" | "409" | "410" | "422" | "429" | "500" | "502" | "503" | "504" | "offline";

export type ErrorAction = "home" | "retry" | "signIn" | "back" | "cart" | "help";

export type ErrorDescription = {
  displayCode: string;
  eyebrow: string;
  headline: string;
  body: string;
  primaryAction: ErrorAction;
  secondaryAction: ErrorAction;
  showsProductScenery: boolean;
};

export const errorCatalog: Record<ErrorKind, ErrorDescription> = {
  "400": { displayCode: "400", eyebrow: "Bad request", headline: "That request got a little tangled.", body: "Something in the link or the form didn't make sense to us. Check it and try once more.", primaryAction: "back", secondaryAction: "home", showsProductScenery: true },
  "401": { displayCode: "401", eyebrow: "Sign in needed", headline: "Sign in to see this page.", body: "This part of Kobbi belongs to your account. Sign in and we'll bring you right back.", primaryAction: "signIn", secondaryAction: "home", showsProductScenery: true },
  "403": { displayCode: "403", eyebrow: "No access", headline: "This door is staff only.", body: "Your account doesn't have permission to open this page. If you run a store, ask its owner to add you.", primaryAction: "home", secondaryAction: "help", showsProductScenery: true },
  "404": { displayCode: "404", eyebrow: "Lost in the market", headline: "This aisle doesn't exist.", body: "The page you're looking for was moved, sold out, or never stocked. There's still plenty to browse.", primaryAction: "home", secondaryAction: "back", showsProductScenery: true },
  "408": { displayCode: "408", eyebrow: "Request timed out", headline: "That took longer than it should.", body: "Your connection or our servers were too slow to finish the request. Give it another go.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
  "409": { displayCode: "409", eyebrow: "Out of sync", headline: "Something changed while you were here.", body: "The price, stock, or your cart was updated in another tab. Refresh to see the latest.", primaryAction: "retry", secondaryAction: "cart", showsProductScenery: false },
  "410": { displayCode: "410", eyebrow: "Gone for good", headline: "This listing has left the shelf.", body: "The store removed this page and it won't be coming back. Similar finds are just below.", primaryAction: "home", secondaryAction: "back", showsProductScenery: true },
  "422": { displayCode: "422", eyebrow: "Couldn't process", headline: "We couldn't use those details.", body: "Some of the information you sent doesn't add up. Go back, check the highlighted fields, and try again.", primaryAction: "back", secondaryAction: "help", showsProductScenery: false },
  "429": { displayCode: "429", eyebrow: "Slow down", headline: "You're moving faster than the market.", body: "We received too many requests in a short time. Wait a moment, then try again.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
  "500": { displayCode: "500", eyebrow: "Something broke", headline: "Our stall tipped over.", body: "An unexpected error happened on our side. Your cart and any payments in escrow are safe. Try again in a moment.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
  "502": { displayCode: "502", eyebrow: "Bad gateway", headline: "A supplier didn't answer.", body: "One of the services behind Kobbi sent back a bad response. It's usually brief, so try again shortly.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
  "503": { displayCode: "503", eyebrow: "Down for maintenance", headline: "We're restocking the shelves.", body: "Kobbi is briefly unavailable while we make improvements. Your orders and escrow balances are untouched.", primaryAction: "retry", secondaryAction: "help", showsProductScenery: false },
  "504": { displayCode: "504", eyebrow: "Gateway timeout", headline: "The line went quiet.", body: "A service we rely on took too long to reply. Please try again in a minute.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
  offline: { displayCode: "Offline", eyebrow: "No connection", headline: "You're off the grid.", body: "We can't reach Kobbi right now. Check your internet connection, then try again.", primaryAction: "retry", secondaryAction: "home", showsProductScenery: false },
};

export const errorKinds = Object.keys(errorCatalog) as ErrorKind[];

export function errorKindForStatusCode(httpStatusCode: number | undefined): ErrorKind {
  const candidate = String(httpStatusCode ?? 500);
  if (candidate in errorCatalog) {
    return candidate as ErrorKind;
  }
  return httpStatusCode !== undefined && httpStatusCode >= 400 && httpStatusCode < 500 ? "400" : "500";
}
