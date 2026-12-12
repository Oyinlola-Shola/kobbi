"use client";

import { useEffect, useState } from "react";

type CatalogQueryState<ResponseData> = { data: ResponseData; isLoading: boolean; hasFailed: boolean };

export function useCatalogQuery<ResponseData>(queryKey: string | null, loadData: () => Promise<ResponseData>, fallbackData: ResponseData): CatalogQueryState<ResponseData> {
  const [settledQuery, setSettledQuery] = useState<{ queryKey: string; data: ResponseData; hasFailed: boolean } | null>(null);
  useEffect(() => {
    if (queryKey === null) {
      return;
    }
    let isCurrent = true;
    loadData().then(
      (data) => isCurrent && setSettledQuery({ queryKey, data, hasFailed: false }),
      () => isCurrent && setSettledQuery({ queryKey, data: fallbackData, hasFailed: true }),
    );
    return () => {
      isCurrent = false;
    };
  }, [queryKey]);
  if (queryKey === null) {
    return { data: fallbackData, isLoading: false, hasFailed: false };
  }
  const isSettled = settledQuery?.queryKey === queryKey;
  return { data: isSettled ? settledQuery.data : (settledQuery?.data ?? fallbackData), isLoading: !isSettled, hasFailed: isSettled && settledQuery.hasFailed };
}
