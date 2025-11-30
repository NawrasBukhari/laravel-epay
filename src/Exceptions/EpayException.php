<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Exceptions;

use Exception;

class EpayException extends Exception
{
    /**
     * Create a new EpayException instance.
     *
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create an exception for API errors.
     *
     * @param string $message
     * @param int $code
     * @return static
     */
    public static function apiError(string $message, int $code = 0): self
    {
        return new static("ePay API Error: {$message}", $code);
    }

    /**
     * Create an exception for token errors.
     *
     * @param string $message
     * @return static
     */
    public static function tokenError(string $message): self
    {
        return new static("ePay Token Error: {$message}", 401);
    }

    /**
     * Create an exception for validation errors.
     *
     * @param string $message
     * @return static
     */
    public static function validationError(string $message): self
    {
        return new static("ePay Validation Error: {$message}", 422);
    }

    /**
     * Create an exception for signature validation errors.
     *
     * @return static
     */
    public static function invalidSignature(): self
    {
        return new static("Invalid callback signature", 403);
    }
}
