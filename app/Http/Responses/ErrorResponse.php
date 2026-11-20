<?php

namespace App\Http\Responses;

use App\Exceptions\ServiceException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorResponse implements Responsable
{
    /**
     * Create a new error response instance.
     */
    public function __construct(
        public int $statusCode = 500,
        public string $message = 'Server Error.',
        public array $errors = [],
    ) {}

    /**
     * Create a new error response instance.
     */
    public static function make(
        int $statusCode = 500,
        string $message = 'Server Error.',
        array $errors = [],
    ): static {
        return new static($statusCode, $message, $errors);
    }

    /**
     * Create an error response from the given exception.
     */
    public static function from(Throwable $e): static
    {
        return match (true) {
            $e instanceof ServiceException => new static(
                statusCode: $e->statusCode,
                message: $e->getMessage(),
                errors: $e->errors,
            ),
            $e instanceof ValidationException => new static(
                statusCode: (int) ($e->status ?? 422),
                message: $e->getMessage(),
                errors: $e->errors(),
            ),
            $e instanceof AuthenticationException => new static(
                statusCode: 401,
                message: $e->getMessage() ?: 'Unauthenticated.',
            ),
            $e instanceof HttpExceptionInterface => new static(
                statusCode: $e->getStatusCode(),
                message: $e->getMessage() ?: (Response::$statusTexts[$e->getStatusCode()] ?? 'Error.'),
            ),
            default => new static(
                statusCode: 500,
                message: config('app.debug') ? $e->getMessage() : 'Server Error.',
            ),
        };
    }

    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'status_code' => $this->statusCode,
            'message' => $this->message,
            'errors' => (object) $this->errors,
        ], $this->statusCode);
    }
}
