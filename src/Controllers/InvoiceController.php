<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\PaymentService;

class InvoiceController
{
    protected PaymentService $paymentService;
    protected array $config;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
        $this->config = config('epay');
    }

    /**
     * Create invoice link.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function create(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'invoice_id' => 'required|string|min:6|max:15',
                'amount' => 'required|numeric|min:0.01',
                'account_id' => 'required|string',
                'description' => 'required|string|max:125',
                'recipient_contact' => 'required|email',
                'recipient_contact_sms' => 'required|regex:/^\+7\d{10}$/',
                'notifier_contact_sms' => 'nullable|regex:/^\+7\d{10}$/',
                'currency' => 'nullable|in:KZT',
                'language' => 'nullable|in:rus,kaz,eng',
                'expire_period' => 'nullable|regex:/^\d+d$/',
                'post_link' => 'nullable|url',
                'failure_post_link' => 'nullable|url',
                'back_link' => 'nullable|url',
                'failure_back_link' => 'nullable|url',
            ]);

            $invoiceRequest = new InvoiceRequest(
                invoiceId: $request->string('invoice_id'),
                amount: (float) $request->input('amount'),
                accountId: $request->string('account_id'),
                description: $request->string('description'),
                recipientContact: $request->string('recipient_contact'),
                recipientContactSms: $request->string('recipient_contact_sms'),
                notifierContactSms: $request->string('notifier_contact_sms'),
                currency: Currency::fromString($request->input('currency')),
                language: Language::fromString($request->input('language')),
                expirePeriod: $request->string('expire_period', $this->config['default_expire_period']),
                postLink: $request->input('post_link') ? url($request->string('post_link')) : url($this->config['callback_url']),
                failurePostLink: $request->input('failure_post_link') ? url($request->string('failure_post_link')) : url($this->config['callback_url']),
                backLink: $request->input('back_link') ? url($request->string('back_link')) : url($this->config['success_url']),
                failureBackLink: $request->input('failure_back_link') ? url($request->string('failure_back_link')) : url($this->config['failure_url']),
            );

            $invoice = $this->paymentService->createInvoiceLink($invoiceRequest);

            return response()->json([
                'success' => true,
                'invoice' => $invoice,
                'payment_url' => $invoice['invoice_url'] ?? null,
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof EpayException ? $e->getCode() : 500);
        }
    }

    /**
     * Check invoice link status.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function status(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'invoice_id' => 'required|string',
            ]);

            $status = $this->paymentService->checkInvoiceLinkStatus($request->string('invoice_id'));

            return response()->json([
                'success' => true,
                'status' => $status,
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof EpayException ? $e->getCode() : 500);
        }
    }

    /**
     * Check transaction status.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function transactionStatus(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'invoice_id' => 'required|string',
            ]);

            $status = $this->paymentService->checkTransactionStatus($request->string('invoice_id'));
            $normalizedStatus = $this->paymentService->normalizeStatus($status['transaction'] ?? []);

            return response()->json([
                'success' => true,
                'status' => $normalizedStatus->value,
                'transaction' => $status['transaction'] ?? null,
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof EpayException ? $e->getCode() : 500);
        }
    }
}
