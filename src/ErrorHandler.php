<?php

namespace XHGui;

use Slim\Exception\HttpException;
use Slim\Handlers\ErrorHandler as SlimErrorHandler;

/**
 * Error handler that does not log expected client errors.
 *
 * Slim's default error handler writes every exception, including routine 404
 * responses for unknown routes, to the error log with a full stack trace.
 * That makes the logs noisy and hides actual server errors.
 */
class ErrorHandler extends SlimErrorHandler
{
    protected function writeToErrorLog(): void
    {
        if ($this->exception instanceof HttpException && $this->isClientError()) {
            return;
        }

        parent::writeToErrorLog();
    }

    private function isClientError(): bool
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }
}
