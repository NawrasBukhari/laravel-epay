<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Enums\ResultCode;
use NawrasBukhari\Epay\Exceptions\EpayException;

class PaymentService
{
    protected array $config;
    protected TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->config = config('epay');
        $this->tokenService = $tokenService;
    }

    /**
     * Create invoice link via API.
     *
     * @param InvoiceRequest $request
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function createInvoiceLink(InvoiceRequest $request): array
    {
        $token = $this->tokenService->getToken();
        $baseUrl = $this->getApiBaseUrl();
        $url = "{$baseUrl}/invoice";

        $payload = $request->toArray($this->config['shop_id']);

        if ($this->config['log_requests']) {
            Log::info('ePay: Creating invoice link', [
                'url' => $url,
                'payload' => $payload,
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->withToken($token['access_token'])
                ->asJson()
                ->post($url, $payload);

            if ($this->config['log_responses']) {
                Log::info('ePay: Invoice link response', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
            }

            if (!$response->successful()) {
                throw EpayException::apiError(
                    "Failed to create invoice link: " . $response->body(),
                    $response->status()
                );
            }

            $data = $response->json();

            // Store invoice in database if enabled
            if ($this->config['store_invoices']) {
                $this->storeInvoice($data);
            }

            return $data;
        } catch (\Exception $e) {
            if ($e instanceof EpayException) {
                throw $e;
            }

            Log::error('ePay: Invoice link creation failed', [
                'error' => $e->getMessage(),
                'url' => $url,
            ]);

            throw EpayException::apiError("Invoice link creation failed: {$e->getMessage()}");
        }
    }

    /**
     * Check invoice link status.
     *
     * @param string $invoiceId
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function checkInvoiceLinkStatus(string $invoiceId): array
    {
        $token = $this->tokenService->getPasswordToken();
        $baseUrl = $this->getApiBaseUrl();
        $url = "{$baseUrl}/invoice-links";

        $payload = [
            'paging' => [
                'skip' => 0,
                'limit' => 20,
            ],
            'searchParameters' => [
                [
                    'name' => 'invoice_id',
                    'method' => '=',
                    'searchParameter' => [$invoiceId],
                ],
            ],
            'orderParameters' => [
                'field' => 'id',
                'typeOrder' => 'DESC',
            ],
        ];

        if ($this->config['log_requests']) {
            Log::info('ePay: Checking invoice link status', [
                'url' => $url,
                'invoice_id' => $invoiceId,
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->withToken($token['access_token'])
                ->asJson()
                ->post($url, $payload);

            if ($this->config['log_responses']) {
                Log::info('ePay: Invoice link status response', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
            }

            if (!$response->successful()) {
                throw EpayException::apiError(
                    "Failed to check invoice link status: " . $response->body(),
                    $response->status()
                );
            }

            $data = $response->json();

            if (isset($data['Records']) && count($data['Records']) > 0) {
                return $data['Records'][0];
            }

            throw EpayException::apiError("Invoice not found: {$invoiceId}", 404);
        } catch (\Exception $e) {
            if ($e instanceof EpayException) {
                throw $e;
            }

            Log::error('ePay: Invoice link status check failed', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoiceId,
            ]);

            throw EpayException::apiError("Invoice link status check failed: {$e->getMessage()}");
        }
    }

    /**
     * Deactivate invoice link.
     *
     * @param string $invoiceLinkId
     * @return bool
     * @throws EpayException
     */
    public function deactivateInvoiceLink(string $invoiceLinkId): bool
    {
        $token = $this->tokenService->getPasswordToken();
        $baseUrl = $this->getApiBaseUrl();
        $url = "{$baseUrl}/deactivate/invoice-links/{$invoiceLinkId}";

        if ($this->config['log_requests']) {
            Log::info('ePay: Deactivating invoice link', [
                'url' => $url,
                'invoice_link_id' => $invoiceLinkId,
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->withToken($token['access_token'])
                ->put($url);

            if ($this->config['log_responses']) {
                Log::info('ePay: Deactivate invoice link response', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('ePay: Deactivate invoice link failed', [
                'error' => $e->getMessage(),
                'invoice_link_id' => $invoiceLinkId,
            ]);

            throw EpayException::apiError("Deactivate invoice link failed: {$e->getMessage()}");
        }
    }

    /**
     * Get widget token for payment widget.
     *
     * @param WidgetRequest $request
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function getWidgetToken(WidgetRequest $request): array
    {
        $additionalParams = [
            'invoiceID' => $request->invoiceId,
            'amount' => $request->amount,
            'curency' => $request->currency->value,
            'terminal' => $request->terminal,
            'scope' => 'webapi usermanagement email_send verification statement statistics payment',
        ];

        // Generate secret_hash if needed (optional, can be empty)
        $additionalParams['secret_hash'] = $this->generateSecretHash();

        return $this->tokenService->getToken($additionalParams);
    }

    /**
     * Check payment transaction status.
     *
     * @param string $invoiceId
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function checkTransactionStatus(string $invoiceId): array
    {
        $token = $this->tokenService->getToken([
            'terminal' => $this->config['terminal_id'],
            'scope' => 'webapi usermanagement email_send verification statement statistics payment',
        ]);

        $baseUrl = $this->getApiBaseUrl();
        $url = "{$baseUrl}/check-status/payment/transaction/{$invoiceId}";

        if ($this->config['log_requests']) {
            Log::info('ePay: Checking transaction status', [
                'url' => $url,
                'invoice_id' => $invoiceId,
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->withToken($token['access_token'])
                ->get($url);

            if ($this->config['log_responses']) {
                Log::info('ePay: Transaction status response', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
            }

            if (!$response->successful()) {
                throw EpayException::apiError(
                    "Failed to check transaction status: " . $response->body(),
                    $response->status()
                );
            }

            $data = $response->json();

            $resultCode = ResultCode::fromString($data['resultCode'] ?? null);
            if ($resultCode !== null && !$resultCode->isSuccess()) {
                throw EpayException::apiError(
                    $data['resultMessage'] ?? $resultCode->getMessage(),
                    (int) $data['resultCode']
                );
            }

            return $data;
        } catch (\Exception $e) {
            if ($e instanceof EpayException) {
                throw $e;
            }

            Log::error('ePay: Transaction status check failed', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoiceId,
            ]);

            throw EpayException::apiError("Transaction status check failed: {$e->getMessage()}");
        }
    }

    /**
     * Normalize payment status.
     *
     * @param array<string, mixed> $transaction
     * @return PaymentStatus
     */
    public function normalizeStatus(array $transaction): PaymentStatus
    {
        // Try statusName first (for refunds)
        if (isset($transaction['statusName'])) {
            $statusName = strtoupper($transaction['statusName']);
            if ($statusName === 'REFUND') {
                return PaymentStatus::REFUNDED;
            }
        }

        // Try status field
        if (isset($transaction['status'])) {
            return PaymentStatus::fromEpayStatus($transaction['status']);
        }

        // Try reasonCode
        if (isset($transaction['reasonCode'])) {
            return PaymentStatus::fromReasonCode($transaction['reasonCode']);
        }

        // Try code field
        if (isset($transaction['code'])) {
            return PaymentStatus::fromCode($transaction['code']);
        }

        return PaymentStatus::PENDING;
    }

    /**
     * Store invoice in database.
     *
     * @param array<string, mixed> $invoiceData
     * @return void
     */
    protected function storeInvoice(array $invoiceData): void
    {
        try {
            DB::table($this->config['invoices_table'])->insert([
                'epay_id' => $invoiceData['id'] ?? null,
                'shop_id' => $invoiceData['shop_id'] ?? null,
                'invoice_id' => $invoiceData['invoice_id'] ?? null,
                'amount' => $invoiceData['amount'] ?? 0,
                'currency' => $invoiceData['currency'] ?? Currency::KZT->value,
                'status' => $invoiceData['status'] ?? 'ACTIVE',
                'invoice_url' => $invoiceData['invoice_url'] ?? null,
                'terminal_id' => $invoiceData['terminal_id'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('ePay: Failed to store invoice in database', [
                'error' => $e->getMessage(),
                'invoice_data' => $invoiceData,
            ]);
        }
    }

    /**
     * Get API base URL based on environment.
     *
     * @return string
     */
    protected function getApiBaseUrl(): string
    {
        $env = Environment::fromString($this->config['env'] ?? 'test');
        
        return $env->isProduction() 
            ? $this->config['prod_api_base'] 
            : $this->config['test_api_base'];
    }

    /**
     * Generate secret hash for widget token.
     *
     * @return string
     */
    protected function generateSecretHash(): string
    {
        return bin2hex(random_bytes(16));
    }
}

