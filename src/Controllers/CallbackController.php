<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;
use NawrasBukhari\Epay\Events\EpayPaymentPending;
use NawrasBukhari\Epay\Events\EpayPaymentRefunded;
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\PaymentService;

class CallbackController
{
    protected array $config;
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->config = config('epay');
        $this->paymentService = $paymentService;
    }

    /**
     * Handle payment callback from ePay.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function callback(Request $request): JsonResponse
    {
        try {
            $data = $request->all();

            if ($this->config['log_requests']) {
                Log::info('ePay: Received callback', [
                    'data' => $this->maskSensitiveData($data),
                ]);
            }

            // Validate signature if enabled
            if ($this->config['validate_signature']) {
                $this->validateSignature($request, $data);
            }

            // Determine payment status
            $status = $this->determineStatus($data);

            // Dispatch appropriate event
            $this->dispatchEvent($status, $data);

            return response()->json([
                'success' => true,
                'message' => 'Callback processed',
            ]);
        } catch (\Exception $e) {
            Log::error('ePay: Callback processing failed', [
                'error' => $e->getMessage(),
                'data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Callback processing failed',
            ], 500);
        }
    }

    /**
     * Handle success redirect.
     *
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
     */
    public function success(Request $request)
    {
        $data = $request->all();

        if ($this->config['log_requests']) {
            Log::info('ePay: Success redirect', ['data' => $this->maskSensitiveData($data)]);
        }

        return view('epay::success', compact('data'));
    }

    /**
     * Handle failure redirect.
     *
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
     */
    public function failure(Request $request)
    {
        $data = $request->all();

        if ($this->config['log_requests']) {
            Log::info('ePay: Failure redirect', ['data' => $this->maskSensitiveData($data)]);
        }

        return view('epay::failure', compact('data'));
    }

    /**
     * Validate callback signature.
     *
     * @param Request $request
     * @param array<string, mixed> $data
     * @return void
     * @throws EpayException
     */
    protected function validateSignature(Request $request, array $data): void
    {
        // Note: ePay documentation may specify signature validation method
        // This is a placeholder - adjust based on actual ePay requirements
        // Common methods: HMAC-SHA256, RSA signature, etc.
        
        // For now, we'll validate that required fields are present
        $required = ['invoiceId', 'amount'];
        
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw EpayException::invalidSignature();
            }
        }
    }

    /**
     * Determine payment status from callback data.
     *
     * @param array<string, mixed> $data
     * @return PaymentStatus
     */
    protected function determineStatus(array $data): PaymentStatus
    {
        // Try statusName first (for refunds)
        if (isset($data['statusName'])) {
            $statusName = strtoupper($data['statusName']);
            if ($statusName === 'REFUND') {
                return PaymentStatus::REFUNDED;
            }
        }

        // Try code field
        if (isset($data['code'])) {
            $status = PaymentStatus::fromCode($data['code']);
            if ($status !== PaymentStatus::PENDING) {
                return $status;
            }
        }

        // Try reasonCode
        if (isset($data['reasonCode'])) {
            $status = PaymentStatus::fromReasonCode($data['reasonCode']);
            if ($status !== PaymentStatus::PENDING) {
                return $status;
            }
        }

        // Try status field
        if (isset($data['status'])) {
            return PaymentStatus::fromEpayStatus($data['status']);
        }

        return PaymentStatus::PENDING;
    }

    /**
     * Dispatch appropriate event based on status.
     *
     * @param PaymentStatus $status
     * @param array<string, mixed> $data
     * @return void
     */
    protected function dispatchEvent(PaymentStatus $status, array $data): void
    {
        match ($status) {
            PaymentStatus::PAID => event(new EpayPaymentSucceeded($data)),
            PaymentStatus::FAILED => event(new EpayPaymentFailed($data)),
            PaymentStatus::REFUNDED => event(new EpayPaymentRefunded($data)),
            default => event(new EpayPaymentPending($data)),
        };
    }

    /**
     * Mask sensitive data for logging.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function maskSensitiveData(array $data): array
    {
        $sensitive = ['cardMask', 'cardId', 'reference', 'approvalCode'];
        
        foreach ($sensitive as $key) {
            if (isset($data[$key])) {
                $data[$key] = str_repeat('*', min(strlen((string) $data[$key]), 8));
            }
        }
        
        return $data;
    }
}
