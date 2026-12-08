<?php

namespace App\Support;

/**
 * The single return type of every service method.
 *
 * Callers check succeeded()/failed() and read the payload from $data,
 * a user-facing $message, validation-style $errors and extra $meta.
 */
class ServiceResponse
{
    public function __construct(
        public bool $success,
        public ?string $message = null,
        public mixed $data = null,
        public array $errors = [],
        public array $meta = []
    ) {}

    public static function success(
        mixed $data = null,
        ?string $message = null,
        array $meta = []
    ): self {
        return new self(
            success: true,
            message: $message,
            data: $data,
            meta: $meta
        );
    }

    public static function error(
        string $message,
        array $errors = [],
        array $meta = []
    ): self {
        return new self(
            success: false,
            message: $message,
            errors: $errors,
            meta: $meta
        );
    }

    public function failed(): bool
    {
        return !$this->success;
    }

    public function succeeded(): bool
    {
        return $this->success;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
            'errors' => $this->errors,
            'meta' => $this->meta,
        ];
    }
}
