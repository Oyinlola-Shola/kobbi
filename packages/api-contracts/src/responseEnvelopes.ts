import type { ApplicationErrorCode } from "./applicationErrorCodes";

export type ApiSuccessResponse<ResponseData> = {
  data: ResponseData;
  meta?: Record<string, unknown>;
};

export type ApiErrorResponse = {
  error: {
    code: ApplicationErrorCode | string;
    message: string;
    details: Record<string, unknown>;
  };
};
