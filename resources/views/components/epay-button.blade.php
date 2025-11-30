@props([
    'amount',
    'orderId',
    'description' => null,
    'accountId' => null,
    'name' => null,
    'language' => null,
    'currency' => null,
    'backLink' => null,
    'failureBackLink' => null,
    'postLink' => null,
    'failurePostLink' => null,
    'buttonText' => 'Pay Now',
    'buttonClass' => 'epay-button',
])

<div class="epay-button-container" data-order-id="{{ $orderId }}" data-amount="{{ $amount }}">
    <button 
        type="button" 
        class="{{ $buttonClass }}"
        data-description="{{ $description }}"
        data-account-id="{{ $accountId }}"
        data-name="{{ $name }}"
        data-language="{{ $language }}"
        data-currency="{{ $currency }}"
        data-back-link="{{ $backLink }}"
        data-failure-back-link="{{ $failureBackLink }}"
        data-post-link="{{ $postLink }}"
        data-failure-post-link="{{ $failurePostLink }}"
    >
        {{ $buttonText }}
    </button>
</div>

@push('scripts')
<script src="{{ asset('vendor/epay/epay-widget.js') }}"></script>
@endpush

