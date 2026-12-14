import type { UserDisplayTheme } from "@kobbi/api-contracts";

export type ColorTheme = Exclude<UserDisplayTheme, "system">;
