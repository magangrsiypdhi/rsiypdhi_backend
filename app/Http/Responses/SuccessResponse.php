<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

class SuccessResponse implements Responsable
{
    /**
     * Create a new success response instance.
     */
    public function __construct(
        public mixed $data = null,
        public string $message = 'Success.',
        public int $statusCode = 200,
        public array $meta = [],
    ) {}

    /**
     * Create a new success response instance.
     */
    public static function make(
        mixed $data = null,
        string $message = 'Success.',
        int $statusCode = 200,
        array $meta = [],
    ): static {
        return new static($data, $message, $statusCode, $meta);
    }

    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'status_code' => $this->statusCode,
            'message' => $this->message,
            'data' => $this->data,
            'meta' => (object) $this->meta,
        ], $this->statusCode);
    }
}
