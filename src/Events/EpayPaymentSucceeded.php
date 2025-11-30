<?php

namespace NawrasBukhari\Epay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EpayPaymentSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public array $paymentData
    ) {
    }
}

