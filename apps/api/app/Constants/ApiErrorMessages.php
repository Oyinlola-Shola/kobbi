<?php

declare(strict_types=1);

namespace App\Constants;

final class ApiErrorMessages
{
    public const string AUTHENTICATION_REQUIRED = 'Authentication is required.';
    public const string PERMISSION_DENIED = 'You are not authorized to perform this action.';
    public const string RESOURCE_NOT_FOUND = 'The requested resource was not found.';
    public const string REQUEST_CONFLICT = 'The request conflicts with the current resource state.';
    public const string REQUEST_VALIDATION_FAILED = 'The request data is invalid.';
    public const string RATE_LIMIT_EXCEEDED = 'Too many requests. Try again later.';
    public const string REQUEST_FAILED = 'The request could not be completed.';
    public const string INTERNAL_SERVER_ERROR = 'An unexpected error occurred.';
    public const string SERVICE_UNAVAILABLE = 'The service is temporarily unavailable.';
}
