<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Enums;

enum Currency: string
{
    case KZT = 'KZT';

    /**
     * Get all currency values as array.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get currency from string.
     *
     * @param string|null $currency
     * @return self
     */
    public static function fromString(?string $currency): self
    {
        return match (strtoupper($currency ?? 'KZT')) {
            'KZT' => self::KZT,
            default => self::KZT,
        };
    }
}

