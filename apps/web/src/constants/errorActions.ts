import type { ErrorAction } from "@/errors";

export const errorActionLabels: Record<ErrorAction, string> = {
  home: "Back to the homepage",
  retry: "Try again",
  signIn: "Sign in",
  back: "Go back",
  cart: "View your cart",
  help: "Visit the help center",
};

export const errorActionHrefs: Partial<Record<ErrorAction, string>> = { home: "/", signIn: "/sign-in", cart: "/carts", help: "/help" };
