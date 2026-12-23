<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Enums\ResultCode;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;
use NawrasBukhari\Epay\Events\EpayPaymentPending;
use NawrasBukhari\Epay\Events\EpayPaymentRefunded;
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\PaymentService;

class CallbackController
{
    public function __construct(protected PaymentService $paymentService)
    {
    }

    /**
     * Handle a payment notification.
     *
     * Anyone can post to this address, so the request only says which invoice to look up.
     * The status, the amount and everything else in the event come from the bank.
     */
    public function callback(Request $request): JsonResponse
    {
        $invoiceId = $request->input('invoiceId');

        if (!is_scalar($invoiceId) || !preg_match('/^\d{6,15}$/D', (string) $invoiceId)) {
            return $this->answer('Invalid invoiceId', 422);
        }

        $invoiceId = (string) $invoiceId;

        try {
            $transaction = $this->findTransaction($invoiceId);

            if ((string) ($transaction['invoiceID'] ?? '') !== $invoiceId) {
                throw EpayException::apiError('The bank answered about another invoice');
            }

            $status = $this->paymentService->normalizeStatus($transaction);
        } catch (EpayException $e) {
            $rejected = $e->getCode() === (int) ResultCode::REJECT->value;
            $neverPaid = $e->getCode() === (int) ResultCode::INVOICE_NOT_FOUND->value
                && $request->input('code') === 'error';

            if (!$rejected && !$neverPaid) {
                Log::warning('ePay: Callback could not be confirmed with the bank', [
                    'invoice_id' => $invoiceId,
                    'error' => $e->getMessage(),
                ]);

                return $this->answer('Payment could not be confirmed', 503);
            }

            $transaction = ['reason' => $e->getMessage()];
            $status = PaymentStatus::FAILED;
        }

        $data = ['invoiceId' => $invoiceId] + $transaction;

        event(match ($status) {
            PaymentStatus::PAID => new EpayPaymentSucceeded($data),
            PaymentStatus::FAILED, PaymentStatus::CANCELED => new EpayPaymentFailed($data),
            PaymentStatus::REFUNDED => new EpayPaymentRefunded($data),
            PaymentStatus::PENDING => new EpayPaymentPending($data),
        });

        return $this->answer('Callback processed');
    }

    /**
     * Success page. It shows what the address says and proves nothing about the payment.
     */
    public function success(Request $request): View
    {
        return view('epay::success', ['data' => $request->all()]);
    }

    /**
     * Failure page.
     */
    public function failure(Request $request): View
    {
        return view('epay::failure', ['data' => $request->all()]);
    }

    /**
     * Ask the bank, and ask again if it has not recorded the payment yet.
     *
     * @return array<string, mixed>
     * @throws EpayException
     */
    protected function findTransaction(string $invoiceId): array
    {
        return retry(
            max(1, (int) config('epay.retry_times')),
            fn (): array => $this->paymentService->checkTransactionStatus($invoiceId)['transaction'] ?? [],
            (int) config('epay.retry_delay'),
            fn (\Throwable $e): bool => in_array($e->getCode(), [
                (int) ResultCode::INVOICE_NOT_FOUND->value,
                (int) ResultCode::TRY_AGAIN_LATER->value,
            ], true),
        );
    }

    protected function answer(string $message, int $status = 200): JsonResponse
    {
        return response()->json(['success' => $status === 200, 'message' => $message], $status);
    }
}
