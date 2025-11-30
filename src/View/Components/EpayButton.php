<?php

namespace NawrasBukhari\Epay\View\Components;

use Illuminate\View\Component;

class EpayButton extends Component
{
    public function __construct(
        public float $amount,
        public string $orderId,
        public ?string $description = null,
        public ?string $accountId = null,
        public ?string $name = null,
        public ?string $language = null,
        public ?string $currency = null,
        public ?string $backLink = null,
        public ?string $failureBackLink = null,
        public ?string $postLink = null,
        public ?string $failurePostLink = null,
        public string $buttonText = 'Pay Now',
        public string $buttonClass = 'epay-button',
    ) {
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('epay::components.epay-button');
    }
}

