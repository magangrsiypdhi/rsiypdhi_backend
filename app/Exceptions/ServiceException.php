<?php

namespace App\Exceptions;

use App\Http\Responses\ErrorResponse;
use Exception;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Throwable;

class ServiceException extends Exception implements Responsable
{
    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public function __construct(
        string $message = 'Service error.',
        public int $statusCode = 400,
        public array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public static function make(
        string $message = 'Service error.',
        int $statusCode = 400,
        array $errors = [],
    ): self {
        return new self($message, $statusCode, $errors);
    }

    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request): JsonResponse
    {
        return ErrorResponse::make(
            statusCode: $this->statusCode,
            message: $this->getMessage(),
            errors: $this->errors,
        )->toResponse($request);
    }
}
