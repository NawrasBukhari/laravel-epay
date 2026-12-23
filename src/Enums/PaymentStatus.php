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

        // Only what the bank is known to call "paid" is paid. Anything new stays pending,
        // and so does AUTH: that money is held until the shop captures it.
        return match (true) {
            in_array($status, ['CHARGE', 'CHARGED', 'PAID', 'SUCCESS'], true) => self::PAID,
            in_array($status, ['FAILED', 'ERROR', 'REJECT', 'REJECTED'], true) => self::FAILED,
            in_array($status, ['REFUND', 'REFUNDED'], true) => self::REFUNDED,
            str_starts_with($status, 'CANCEL') => self::CANCELED,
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

