export function readRedirectPathAfterAuthentication(fallbackPath = "/"): string {
  const requestedPath = new URLSearchParams(window.location.search).get("next");
  if (!requestedPath || !requestedPath.startsWith("/") || requestedPath.startsWith("//") || requestedPath.startsWith("/\\")) {
    return fallbackPath;
  }
  const requestedUrl = new URL(requestedPath, window.location.origin);
  if (requestedUrl.origin !== window.location.origin || ["/sign-in", "/sign-up"].includes(requestedUrl.pathname.replace(/\/+$/, ""))) {
    return fallbackPath;
  }
  return requestedPath;
}
