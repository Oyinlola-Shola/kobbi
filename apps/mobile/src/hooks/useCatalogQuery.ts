import type { KobbiCatalogApi } from '@kobbi/api-contracts';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useCatalogApi } from '../app/providers/CatalogApiProvider';
import type { ErrorKind } from '../app/routes/routeDefinitions';

export type CatalogQueryState<ResponseData> =
  | { status: 'loading' }
  | { status: 'success'; data: ResponseData }
  | { status: 'error'; errorKind: ErrorKind };

export type CatalogQueryResult<ResponseData> = CatalogQueryState<ResponseData> & { retry: () => void };

export function classifyRequestError(error: unknown): ErrorKind {
  const message = error instanceof Error ? error.message.toLowerCase() : '';
  return message.includes('network') || message.includes('offline') ? 'offline' : 'serverError';
}

export function useCatalogQuery<ResponseData>(loadData: (catalogApi: KobbiCatalogApi) => Promise<ResponseData>, queryKey: string): CatalogQueryResult<ResponseData> {
  const catalogApi = useCatalogApi();
  const [state, setState] = useState<CatalogQueryState<ResponseData>>({ status: 'loading' });
  const [attemptNumber, setAttemptNumber] = useState(0);
  const loadDataReference = useRef(loadData);
  loadDataReference.current = loadData;

  useEffect(() => {
    let isCurrent = true;
    setState({ status: 'loading' });
    loadDataReference
      .current(catalogApi)
      .then(data => isCurrent && setState({ status: 'success', data }))
      .catch((error: unknown) => isCurrent && setState({ status: 'error', errorKind: classifyRequestError(error) }));
    return () => {
      isCurrent = false;
    };
  }, [catalogApi, queryKey, attemptNumber]);

  const retry = useCallback(() => setAttemptNumber(currentAttempt => currentAttempt + 1), []);
  return { ...state, retry };
}
