<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Enums;

enum Language: string
{
    case RUSSIAN = 'rus';
    case KAZAKH = 'kaz';
    case ENGLISH = 'eng';

    /**
     * Get all language values as array.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get language from string (case-insensitive).
     *
     * @param string|null $language
     * @return self
     */
    public static function fromString(?string $language): self
    {
        if ($language === null) {
            return self::RUSSIAN;
        }

        $lang = strtolower($language);

        return match ($lang) {
            'rus', 'ru', 'russian' => self::RUSSIAN,
            'kaz', 'kk', 'kazakh' => self::KAZAKH,
            'eng', 'en', 'english' => self::ENGLISH,
            default => self::RUSSIAN,
        };
    }

    /**
     * Get language for widget (uppercase).
     *
     * @return string
     */
    public function toWidgetFormat(): string
    {
        return match ($this) {
            self::RUSSIAN => 'RUS',
            self::KAZAKH => 'KAZ',
            self::ENGLISH => 'ENG',
        };
    }

    /**
     * Get display name.
     *
     * @return string
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::RUSSIAN => 'Russian',
            self::KAZAKH => 'Kazakh',
            self::ENGLISH => 'English',
        };
    }
}

