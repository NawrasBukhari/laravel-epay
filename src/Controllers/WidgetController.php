<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\PaymentService;

class WidgetController
{
    protected PaymentService $paymentService;
    protected array $config;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
        $this->config = config('epay');
    }

    /**
     * Get widget token and configuration.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getWidgetConfig(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'invoice_id' => 'required|string|min:6|max:15',
                'invoice_id_alt' => 'nullable|string',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string|max:125',
                'account_id' => 'nullable|string',
                'name' => 'nullable|string',
                'data' => 'nullable|string',
                'currency' => 'nullable|string',
                'back_link' => 'nullable|string',
                'failure_back_link' => 'nullable|string',
                'post_link' => 'nullable|string',
                'failure_post_link' => 'nullable|string',
                'language' => 'nullable|in:rus,kaz,eng,RUS,KAZ,ENG',
            ]);

            $languageInput = $request->input('language', $this->config['default_language']);
            $language = Language::fromString($languageInput);

            $widgetRequest = new WidgetRequest(
                invoiceId: $request->input('invoice_id'),
                amount: (float) $request->input('amount'),
                terminal: $this->config['terminal_id'],
                invoiceIdAlt: $request->input('invoice_id_alt'),
                backLink: url($request->input('back_link') ?? $this->config['success_url']),
                failureBackLink: url($request->input('failure_back_link') ?? $this->config['failure_url']),
                postLink: $request->input('post_link') ? url($request->input('post_link')) : url($this->config['callback_url']),
                failurePostLink: $request->input('failure_post_link') ? url($request->input('failure_post_link')) : url($this->config['callback_url']),
                language: $language,
                description: $request->input('description'),
                accountId: $request->input('account_id'),
                currency: Currency::fromString($request->input('currency')),
                name: $request->input('name'),
                data: $request->input('data'),
            );

            $token = $this->paymentService->getWidgetToken($widgetRequest);
            $widgetData = $widgetRequest->toArray($token);

            return response()->json([
                'success' => true,
                'widget_js_url' => $this->getWidgetJsUrl(),
                'config' => $widgetData,
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof EpayException ? $e->httpStatus() : 500);
        }
    }

    /**
     * Get widget JavaScript URL.
     *
     * @return string
     */
    protected function getWidgetJsUrl(): string
    {
        $env = Environment::fromString($this->config['env'] ?? 'test');
        
        return $env->isProduction() 
            ? $this->config['prod_widget_js'] 
            : $this->config['test_widget_js'];
    }
}
