import type { ApiErrorResponse, ApiSuccessResponse } from "@kobbi/api-contracts";
import { readVersionedApiBaseUrl } from "@/config/apiConfiguration";

export class KobbiApiRequestError extends Error {
  constructor(
    readonly httpStatusCode: number,
    readonly apiErrorResponse: ApiErrorResponse | null,
  ) {
    super(apiErrorResponse?.error.message ?? `Kobbi API request failed with status ${httpStatusCode}.`);
  }
}

export async function requestKobbiApi<ResponseData>(
  pathRelativeToVersionedApi: string,
  requestOptions: RequestInit = {},
): Promise<ApiSuccessResponse<ResponseData>> {
  const response = await fetch(`${readVersionedApiBaseUrl()}${pathRelativeToVersionedApi}`, {
    ...requestOptions,
    credentials: "include",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...requestOptions.headers,
    },
  });

  if (!response.ok) {
    const apiErrorResponse = (await response.json().catch(() => null)) as ApiErrorResponse | null;
    throw new KobbiApiRequestError(response.status, apiErrorResponse);
  }

  const responseText = await response.text();
  return (responseText ? JSON.parse(responseText) : { data: null }) as ApiSuccessResponse<ResponseData>;
}
