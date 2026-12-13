import type { KobbiCatalogApi } from "@kobbi/api-contracts";
import { createMockCatalogApi } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { createHttpCatalogApi } from "./httpCatalogApi";
import { readMockSessionAccount } from "./mockAuthenticationApi";

export const catalogApi: KobbiCatalogApi = catalogDataSource === "api" ? createHttpCatalogApi() : createMockCatalogApi(new Map(), () => readMockSessionAccount()?.managedStoreSlugs ?? []);
