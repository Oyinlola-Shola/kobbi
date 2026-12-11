import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  cacheComponents: true,
  partialPrefetching: true,
  transpilePackages: ["@kobbi/api-contracts", "@kobbi/shared-config", "@kobbi/shared-types"],
};

export default nextConfig;
