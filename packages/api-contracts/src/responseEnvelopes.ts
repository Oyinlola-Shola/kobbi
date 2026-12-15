import type { ApplicationErrorCode } from "./applicationErrorCodes";

export type ApiSuccessResponse<ResponseData> = {
  data: ResponseData;
  meta?: Record<string, unknown>;
};

export type ApiErrorResponse = {
  error: {
    code: ApplicationErrorCode;
    message: string;
    details: Record<string, unknown>;
    retryable: boolean;
  };
};
