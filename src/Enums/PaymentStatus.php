<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case FAILED = 'failed';
    case CANCELED = 'canceled';
    case REFUNDED = 'refunded';

    /**
     * Get all status values as array.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get status from ePay status string.
     *
     * @param string|null $status
     * @return self
     */
    public static function fromEpayStatus(?string $status): self
    {
        if ($status === null) {
            return self::PENDING;
        }

        $status = strtoupper($status);

        return match ($status) {
            'CHARGED', 'PAID', 'SUCCESS' => self::PAID,
            'FAILED', 'ERROR', 'REJECTED' => self::FAILED,
            'CANCELED', 'CANCELLED' => self::CANCELED,
            'REFUND' => self::REFUNDED,
            default => self::PENDING,
        };
    }

    /**
     * Get status from reason code.
     *
     * @param string|int|null $reasonCode
     * @return self
     */
    public static function fromReasonCode(string|int|null $reasonCode): self
    {
        if ($reasonCode === null) {
            return self::PENDING;
        }

        $code = (string) $reasonCode;

        return match ($code) {
            '0', '00' => self::PAID,
            default => self::PENDING,
        };
    }

    /**
     * Get status from code field.
     *
     * @param string|null $code
     * @return self
     */
    public static function fromCode(?string $code): self
    {
        if ($code === null) {
            return self::PENDING;
        }

        return match (strtolower($code)) {
            'ok' => self::PAID,
            'error' => self::FAILED,
            default => self::PENDING,
        };
    }

    /**
     * Check if status is successful.
     *
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return $this === self::PAID;
    }

    /**
     * Check if status is failed.
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this === self::FAILED;
    }

    /**
     * Check if status is pending.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }
}

