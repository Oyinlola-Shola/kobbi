"use client";

import { useEffect, useRef, useState } from "react";

type CatalogQueryState<ResponseData> = { data: ResponseData; isLoading: boolean; hasFailed: boolean; error: unknown };

export function useCatalogQuery<ResponseData>(queryKey: string | null, loadData: () => Promise<ResponseData>, fallbackData: ResponseData): CatalogQueryState<ResponseData> {
  const [settledQuery, setSettledQuery] = useState<{ queryKey: string; data: ResponseData; hasFailed: boolean; error: unknown } | null>(null);
  const latestLoader = useRef({ loadData, fallbackData });

  useEffect(() => {
    latestLoader.current = { loadData, fallbackData };
  });

  useEffect(() => {
    if (queryKey === null) {
      return;
    }
    let isCurrent = true;
    latestLoader.current.loadData().then(
      (data) => isCurrent && setSettledQuery({ queryKey, data, hasFailed: false, error: null }),
      (error: unknown) => isCurrent && setSettledQuery({ queryKey, data: latestLoader.current.fallbackData, hasFailed: true, error }),
    );
    return () => {
      isCurrent = false;
    };
  }, [queryKey]);

  if (queryKey === null) {
    return { data: fallbackData, isLoading: false, hasFailed: false, error: null };
  }
  const isSettled = settledQuery?.queryKey === queryKey;
  return { data: isSettled ? settledQuery.data : (settledQuery?.data ?? fallbackData), isLoading: !isSettled, hasFailed: isSettled && settledQuery.hasFailed, error: isSettled ? settledQuery.error : null };
}
