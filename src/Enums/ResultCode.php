<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Enums;

enum ResultCode: string
{
    case SUCCESS = '100';
    case REJECT = '101';
    case INVOICE_NOT_FOUND = '102';
    case ERROR = '103';
    case TERMINAL_ABSENT = '104';
    case TRY_AGAIN_LATER = '107';
    case TERMINAL_NOT_BELONGS = '109';

    /**
     * Get all result code values as array.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get result code from string.
     *
     * @param string|int|null $code
     * @return self|null
     */
    public static function fromString(string|int|null $code): ?self
    {
        if ($code === null) {
            return null;
        }

        $codeStr = (string) $code;

        return match ($codeStr) {
            '100' => self::SUCCESS,
            '101' => self::REJECT,
            '102' => self::INVOICE_NOT_FOUND,
            '103' => self::ERROR,
            '104' => self::TERMINAL_ABSENT,
            '107' => self::TRY_AGAIN_LATER,
            '109' => self::TERMINAL_NOT_BELONGS,
            default => null,
        };
    }

    /**
     * Check if result code is success.
     *
     * @return bool
     */
    public function isSuccess(): bool
    {
        return $this === self::SUCCESS;
    }

    /**
     * Get message for result code.
     *
     * @return string
     */
    public function getMessage(): string
    {
        return match ($this) {
            self::SUCCESS => 'Success',
            self::REJECT => 'Reject',
            self::INVOICE_NOT_FOUND => 'Invoice not found, try again later or check transaction type (payment/p2p)',
            self::ERROR => 'Error, try again or contact support',
            self::TERMINAL_ABSENT => 'Field terminal absent in token',
            self::TRY_AGAIN_LATER => 'Try again later',
            self::TERMINAL_NOT_BELONGS => 'Terminal does not belong to the client, check provided request',
        };
    }
}

