<?php

namespace App\Support;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

/**
 * The base of every service: ServiceResponse helpers and a guarded execute()
 * that turns thrown exceptions into logged error responses.
 */
abstract class BaseService
{
    protected function success(
        mixed $data = null,
        ?string $message = "Success",
        array $meta = []
    ): ServiceResponse {
        return ServiceResponse::success($data, $message, $meta);
    }

    protected function error(
        string $message,
        array $errors = [],
        array $meta = []
    ): ServiceResponse {
        return ServiceResponse::error($message, $errors, $meta);
    }

    /**
     * Runs $callback and wraps its result in a successful ServiceResponse,
     * unless it already returns one. Exceptions are matched against $handlers
     * (exception class => callable returning a ServiceResponse) first, then
     * logged and returned as $defaultErrorMessage.
     */
    protected function execute(
        callable $callback,
        string $defaultErrorMessage,
        array $context = [],
        array $handlers = [],
        ?string $successMessage = "Success",
    ): ServiceResponse {
        try {
            $result = $callback();

            if ($result instanceof ServiceResponse) {
                return $result;
            }

            return $this->success($result, $successMessage);

        } catch (\Throwable $e) {

            // Custom handlers (per method)
            foreach ($handlers as $exceptionClass => $handler) {
                if ($e instanceof $exceptionClass) {
                    return $handler($e);
                }
            }

            // Fallback (centralized)
            return $this->handleException($e, $defaultErrorMessage, $context);
        }
    }

    /**
     * A handler for execute() that answers a missing record with $message
     * instead of logging it as a failure.
     */
    protected function notFound(string $message): array
    {
        return [
            ModelNotFoundException::class => fn () => $this->error($message),
        ];
    }

    protected function handleException(\Throwable $e, string $message, array $context): ServiceResponse
    {
        Log::error($message, array_merge($context, [
            'exception' => $e,
        ]));

        return $this->error($message);
    }
}
