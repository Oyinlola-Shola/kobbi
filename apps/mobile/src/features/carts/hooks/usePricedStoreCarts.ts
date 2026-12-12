import type { StoreCart } from '@kobbi/api-contracts';
import { useCallback, useEffect, useState } from 'react';
import { useCatalogApi } from '../../../app/providers/CatalogApiProvider';
import type { ErrorKind } from '../../../app/routes/routeDefinitions';
import { classifyRequestError } from '../../../hooks/useCatalogQuery';
import { useCartLines } from './useCartLines';

export type PricedStoreCartsResult = { storeCarts: StoreCart[] | null; errorKind: ErrorKind | null; retry: () => void };

export function usePricedStoreCarts(): PricedStoreCartsResult {
  const catalogApi = useCatalogApi();
  const cartLines = useCartLines();
  const [storeCarts, setStoreCarts] = useState<StoreCart[] | null>(null);
  const [errorKind, setErrorKind] = useState<ErrorKind | null>(null);
  const [attemptNumber, setAttemptNumber] = useState(0);

  useEffect(() => {
    let isCurrent = true;
    catalogApi
      .priceStoreCarts(cartLines)
      .then(pricedCarts => {
        if (isCurrent) {
          setStoreCarts(pricedCarts);
          setErrorKind(null);
        }
      })
      .catch((error: unknown) => isCurrent && setErrorKind(classifyRequestError(error)));
    return () => {
      isCurrent = false;
    };
  }, [catalogApi, cartLines, attemptNumber]);

  const retry = useCallback(() => setAttemptNumber(currentAttempt => currentAttempt + 1), []);
  return { storeCarts, errorKind, retry };
}
