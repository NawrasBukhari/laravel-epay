<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Exceptions\EpayException;

class TokenService
{
    protected array $config;

    public function __construct()
    {
        $this->config = config('epay');
    }

    /**
     * Get OAuth2 access token (client credentials grant).
     *
     * @param array<string, mixed> $additionalParams Additional parameters for token request
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function getToken(array $additionalParams = []): array
    {
        $cacheKey = $this->getCacheKey($additionalParams);
        
        // Try to get from cache first
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            if ($this->config['debug']) {
                Log::debug('ePay: Using cached token', ['cache_key' => $cacheKey]);
            }
            return $cached;
        }

        // Request new token
        $token = $this->requestToken($additionalParams);
        
        // Cache the token with TTL (subtract 200 seconds as buffer)
        $ttl = ($token['expires_in'] ?? $this->config['token_cache_ttl']) - 200;
        if ($ttl > 0) {
            Cache::put($cacheKey, $token, now()->addSeconds($ttl));
        }

        return $token;
    }

    /**
     * Get token for invoice link status check (password grant).
     *
     * @return array<string, mixed>
     * @throws EpayException
     */
    public function getPasswordToken(): array
    {
        $cacheKey = $this->config['token_cache_key'] . ':password';
        
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            if ($this->config['debug']) {
                Log::debug('ePay: Using cached password token');
            }
            return $cached;
        }

        $token = $this->requestPasswordToken();
        
        $ttl = ($token['expires_in'] ?? 900) - 100; // Default 900 seconds for password grant
        if ($ttl > 0) {
            Cache::put($cacheKey, $token, now()->addSeconds($ttl));
        }

        return $token;
    }

    /**
     * Request OAuth2 token using client credentials.
     *
     * @param array<string, mixed> $additionalParams
     * @return array<string, mixed>
     * @throws EpayException
     */
    protected function requestToken(array $additionalParams = []): array
    {
        $baseUrl = $this->getBaseUrl();
        $url = "{$baseUrl}/oauth2/token";

        $params = array_merge([
            'grant_type' => 'client_credentials',
            'scope' => 'payment',
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
        ], $additionalParams);

        if ($this->config['log_requests']) {
            Log::info('ePay: Requesting OAuth2 token', [
                'url' => $url,
                'params' => $this->maskSecrets($params),
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->asForm()
                ->post($url, $params);

            if ($this->config['log_responses']) {
                Log::info('ePay: Token response', [
                    'status' => $response->status(),
                    'body' => $this->maskSecrets($response->json()),
                ]);
            }

            if (!$response->successful()) {
                throw EpayException::tokenError(
                    "Failed to obtain token: " . $response->body()
                );
            }

            $data = $response->json();
            
            if (!isset($data['access_token'])) {
                throw EpayException::tokenError('Invalid token response: missing access_token');
            }

            return $data;
        } catch (\Exception $e) {
            if ($e instanceof EpayException) {
                throw $e;
            }
            
            Log::error('ePay: Token request failed', [
                'error' => $e->getMessage(),
                'url' => $url,
            ]);
            
            throw EpayException::tokenError("Token request failed: {$e->getMessage()}");
        }
    }

    /**
     * Request OAuth2 token using password grant.
     *
     * @return array<string, mixed>
     * @throws EpayException
     */
    protected function requestPasswordToken(): array
    {
        $baseUrl = $this->getBaseUrl();
        $url = "{$baseUrl}/oauth2/token";

        $params = [
            'grant_type' => 'password',
            'username' => $this->config['username'],
            'password' => $this->config['password'],
            'scope' => 'api',
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
        ];

        if (empty($params['username']) || empty($params['password'])) {
            throw EpayException::validationError('Username and password are required for password grant');
        }

        if ($this->config['log_requests']) {
            Log::info('ePay: Requesting password token', [
                'url' => $url,
                'params' => $this->maskSecrets($params),
            ]);
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->asForm()
                ->post($url, $params);

            if ($this->config['log_responses']) {
                Log::info('ePay: Password token response', [
                    'status' => $response->status(),
                    'body' => $this->maskSecrets($response->json()),
                ]);
            }

            if (!$response->successful()) {
                throw EpayException::tokenError(
                    "Failed to obtain password token: " . $response->body()
                );
            }

            $data = $response->json();
            
            if (!isset($data['access_token'])) {
                throw EpayException::tokenError('Invalid password token response: missing access_token');
            }

            return $data;
        } catch (\Exception $e) {
            if ($e instanceof EpayException) {
                throw $e;
            }
            
            Log::error('ePay: Password token request failed', [
                'error' => $e->getMessage(),
                'url' => $url,
            ]);
            
            throw EpayException::tokenError("Password token request failed: {$e->getMessage()}");
        }
    }

    /**
     * Clear cached token.
     *
     * @param array<string, mixed> $additionalParams
     * @return void
     */
    public function clearToken(array $additionalParams = []): void
    {
        $cacheKey = $this->getCacheKey($additionalParams);
        Cache::forget($cacheKey);
    }

    /**
     * Clear password token cache.
     *
     * @return void
     */
    public function clearPasswordToken(): void
    {
        $cacheKey = $this->config['token_cache_key'] . ':password';
        Cache::forget($cacheKey);
    }

    /**
     * Get cache key for token.
     *
     * @param array<string, mixed> $additionalParams
     * @return string
     */
    protected function getCacheKey(array $additionalParams = []): string
    {
        $key = $this->config['token_cache_key'];
        
        if (!empty($additionalParams)) {
            $key .= ':' . md5(serialize($additionalParams));
        }
        
        return $key;
    }

    /**
     * Get base URL based on environment.
     *
     * @return string
     */
    protected function getBaseUrl(): string
    {
        $env = Environment::fromString($this->config['env'] ?? 'test');
        
        return $env->isProduction() 
            ? $this->config['prod_base'] 
            : $this->config['test_base'];
    }

    /**
     * Mask sensitive data in logs.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function maskSecrets(array $data): array
    {
        $sensitive = ['client_secret', 'password', 'access_token', 'refresh_token'];
        
        foreach ($sensitive as $key) {
            if (isset($data[$key])) {
                $data[$key] = str_repeat('*', min(strlen((string) $data[$key]), 8));
            }
        }
        
        return $data;
    }
}
