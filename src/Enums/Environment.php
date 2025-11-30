<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Enums;

enum Environment: string
{
    case TEST = 'test';
    case PRODUCTION = 'prod';

    /**
     * Get all environment values as array.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get environment from string.
     *
     * @param string|null $env
     * @return self
     */
    public static function fromString(?string $env): self
    {
        return match (strtolower($env ?? 'test')) {
            'prod', 'production' => self::PRODUCTION,
            default => self::TEST,
        };
    }

    /**
     * Check if environment is production.
     *
     * @return bool
     */
    public function isProduction(): bool
    {
        return $this === self::PRODUCTION;
    }

    /**
     * Check if environment is test.
     *
     * @return bool
     */
    public function isTest(): bool
    {
        return $this === self::TEST;
    }
}

