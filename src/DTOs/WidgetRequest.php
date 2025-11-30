<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\DTOs;

use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

class WidgetRequest
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly float $amount,
        public readonly string $terminal,
        public readonly ?string $invoiceIdAlt = null,
        public readonly ?string $backLink = null,
        public readonly ?string $failureBackLink = null,
        public readonly ?string $postLink = null,
        public readonly ?string $failurePostLink = null,
        public readonly Language $language = Language::RUSSIAN,
        public readonly ?string $description = null,
        public readonly ?string $accountId = null,
        public readonly Currency $currency = Currency::KZT,
        public readonly ?string $name = null,
        public readonly ?string $data = null,
    ) {
    }

    /**
     * Convert to array for widget initialization.
     *
     * @param array<string, mixed> $auth
     * @return array<string, mixed>
     */
    public function toArray(array $auth): array
    {
        $data = [
            'invoiceId' => $this->invoiceId,
            'terminal' => $this->terminal,
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'language' => $this->language->toWidgetFormat(),
            'auth' => $auth,
        ];

        if ($this->invoiceIdAlt !== null) {
            $data['invoiceIdAlt'] = $this->invoiceIdAlt;
        }

        if ($this->backLink !== null) {
            $data['backLink'] = $this->backLink;
        }

        if ($this->failureBackLink !== null) {
            $data['failureBackLink'] = $this->failureBackLink;
        }

        if ($this->postLink !== null) {
            $data['postLink'] = $this->postLink;
        }

        if ($this->failurePostLink !== null) {
            $data['failurePostLink'] = $this->failurePostLink;
        }

        if ($this->description !== null) {
            $data['description'] = $this->description;
        }

        if ($this->accountId !== null) {
            $data['accountId'] = $this->accountId;
        }

        if ($this->name !== null) {
            $data['name'] = $this->name;
        }

        if ($this->data !== null) {
            $data['data'] = $this->data;
        }

        return $data;
    }
}
