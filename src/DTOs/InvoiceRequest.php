<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\DTOs;

use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

class InvoiceRequest
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly float $amount,
        public readonly string $accountId,
        public readonly string $description,
        public readonly string $recipientContact,
        public readonly string $recipientContactSms,
        public readonly ?string $notifierContactSms = null,
        public readonly Currency $currency = Currency::KZT,
        public readonly Language $language = Language::RUSSIAN,
        public readonly string $expirePeriod = '2d',
        public readonly ?string $postLink = null,
        public readonly ?string $failurePostLink = null,
        public readonly ?string $backLink = null,
        public readonly ?string $failureBackLink = null,
    ) {
    }

    /**
     * Convert to array for API request.
     *
     * @param string $shopId
     * @return array<string, mixed>
     */
    public function toArray(string $shopId): array
    {
        $data = [
            'shop_id' => $shopId,
            'account_id' => $this->accountId,
            'invoice_id' => $this->invoiceId,
            'amount' => $this->amount,
            'language' => $this->language->value,
            'description' => $this->description,
            'expire_period' => $this->expirePeriod,
            'recipient_contact' => $this->recipientContact,
            'recipient_contact_sms' => $this->recipientContactSms,
            'currency' => $this->currency->value,
        ];

        if ($this->notifierContactSms !== null) {
            $data['notifier_contact_sms'] = $this->notifierContactSms;
        }

        if ($this->postLink !== null) {
            $data['post_link'] = $this->postLink;
        }

        if ($this->failurePostLink !== null) {
            $data['failure_post_link'] = $this->failurePostLink;
        }

        if ($this->backLink !== null) {
            $data['back_link'] = $this->backLink;
        }

        if ($this->failureBackLink !== null) {
            $data['failure_back_link'] = $this->failureBackLink;
        }

        return $data;
    }
}
