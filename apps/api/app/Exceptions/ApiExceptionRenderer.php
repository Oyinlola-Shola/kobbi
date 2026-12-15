<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Constants\ApiErrorMessages;
use App\Errors\ApplicationErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiExceptionRenderer
{
    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        $error = $this->describe($exception);
        return new JsonResponse([
            'error' => [
                'code' => $error['code']->value,
                'message' => $error['message'],
                'details' => (object) $error['details'],
                'retryable' => $error['retryable'],
            ],
        ], $error['status'], $error['headers']);
    }

    private function describe(Throwable $exception): array
    {
        $status = $this->statusCode($exception);
        if ($exception instanceof KobbiApplicationException) {
            return [
                'status' => $status, 'code' => $exception->applicationErrorCode(),
                'message' => $exception->getMessage(), 'details' => $exception->errorDetails(),
                'retryable' => $this->isRetryable($exception, $status), 'headers' => [],
            ];
        }

        return [
            'status' => $status,
            'code' => $this->errorCode($status),
            'message' => $this->errorMessage($status),
            'details' => $exception instanceof ValidationException ? ['fields' => $exception->errors()] : [],
            'retryable' => $this->isRetryable($exception, $status),
            'headers' => $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [],
        ];
    }

    private function statusCode(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof KobbiApplicationException => $exception->httpStatusCode(),
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof ModelNotFoundException => 404,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
    }

    private function errorCode(int $status): ApplicationErrorCode
    {
        return match ($status) {
            401 => ApplicationErrorCode::AuthenticationRequired,
            403 => ApplicationErrorCode::PermissionDenied,
            404 => ApplicationErrorCode::ResourceNotFound,
            409 => ApplicationErrorCode::RequestConflict,
            422 => ApplicationErrorCode::RequestValidationFailed,
            429 => ApplicationErrorCode::RateLimitExceeded,
            503 => ApplicationErrorCode::ServiceUnavailable,
            default => $status >= 500
                ? ApplicationErrorCode::InternalServerError
                : ApplicationErrorCode::RequestFailed,
        };
    }

    private function errorMessage(int $status): string
    {
        return match ($status) {
            401 => ApiErrorMessages::AUTHENTICATION_REQUIRED,
            403 => ApiErrorMessages::PERMISSION_DENIED,
            404 => ApiErrorMessages::RESOURCE_NOT_FOUND,
            409 => ApiErrorMessages::REQUEST_CONFLICT,
            422 => ApiErrorMessages::REQUEST_VALIDATION_FAILED,
            429 => ApiErrorMessages::RATE_LIMIT_EXCEEDED,
            503 => ApiErrorMessages::SERVICE_UNAVAILABLE,
            default => $status >= 500
                ? ApiErrorMessages::INTERNAL_SERVER_ERROR
                : ApiErrorMessages::REQUEST_FAILED,
        };
    }

    private function isRetryable(Throwable $exception, int $status): bool
    {
        return $status === 429 || ($status === 503 && ! ($exception instanceof KobbiApplicationException));
    }
}
