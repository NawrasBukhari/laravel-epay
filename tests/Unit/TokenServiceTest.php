<?php

namespace NawrasBukhari\Epay\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\TokenService;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TokenServiceTest extends TestCase
{
    protected TokenService $tokenService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tokenService = new TokenService();
        Cache::flush();
    }

    #[Test]
    public function it_can_get_oauth2_token()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
                'scope' => 'payment',
            ], 200),
        ]);

        $token = $this->tokenService->getToken();

        $this->assertArrayHasKey('access_token', $token);
        $this->assertEquals('test-token', $token['access_token']);
        $this->assertEquals('Bearer', $token['token_type']);
    }

    #[Test]
    public function it_caches_token()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $token1 = $this->tokenService->getToken();
        $token2 = $this->tokenService->getToken();

        // Should only make one HTTP request
        Http::assertSentCount(1);
        $this->assertEquals($token1['access_token'], $token2['access_token']);
    }

    #[Test]
    public function it_throws_exception_on_invalid_response()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'error' => 'invalid_client',
            ], 401),
        ]);

        $this->expectException(EpayException::class);
        $this->tokenService->getToken();
    }

    #[Test]
    public function it_throws_exception_when_access_token_missing()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $this->expectException(EpayException::class);
        $this->expectExceptionMessage('missing access_token');
        $this->tokenService->getToken();
    }

    #[Test]
    public function it_can_clear_cached_token()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $this->tokenService->getToken();
        $this->tokenService->clearToken();
        
        // Next call should make a new request
        $this->tokenService->getToken();
        
        Http::assertSentCount(2);
    }

    #[Test]
    public function it_can_get_token_with_additional_params()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $token = $this->tokenService->getToken([
            'invoiceID' => '123456',
            'amount' => 100,
        ]);

        $this->assertArrayHasKey('access_token', $token);
        
        // Verify additional params were sent
        Http::assertSent(function ($request) {
            $body = $request->body();
            return str_contains($body, 'invoiceID') && str_contains($body, '123456');
        });
    }

    #[Test]
    public function it_uses_different_cache_keys_for_different_params()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $token1 = $this->tokenService->getToken(['invoiceID' => '111']);
        $token2 = $this->tokenService->getToken(['invoiceID' => '222']);

        // Should make 2 requests for different params
        Http::assertSentCount(2);
    }

    #[Test]
    public function it_can_get_password_token()
    {
        $this->app['config']->set('epay.username', 'test@example.com');
        $this->app['config']->set('epay.password', 'test-password');

        // Recreate service to pick up new config
        $tokenService = new TokenService();

        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'password-token',
                'expires_in' => 900,
                'refresh_token' => 'refresh-token',
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $token = $tokenService->getPasswordToken();

        $this->assertArrayHasKey('access_token', $token);
        $this->assertEquals('password-token', $token['access_token']);
    }

    #[Test]
    public function it_throws_exception_when_password_credentials_missing()
    {
        $this->app['config']->set('epay.username', null);
        $this->app['config']->set('epay.password', null);

        // Recreate service to pick up new config
        $tokenService = new TokenService();

        $this->expectException(EpayException::class);
        $this->expectExceptionMessage('Username and password are required');
        $tokenService->getPasswordToken();
    }

    #[Test]
    public function it_caches_password_token()
    {
        $this->app['config']->set('epay.username', 'test@example.com');
        $this->app['config']->set('epay.password', 'test-password');

        // Recreate service to pick up new config
        $tokenService = new TokenService();

        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'password-token',
                'expires_in' => 900,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $tokenService->getPasswordToken();
        $tokenService->getPasswordToken();

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_can_clear_password_token()
    {
        $this->app['config']->set('epay.username', 'test@example.com');
        $this->app['config']->set('epay.password', 'test-password');

        // Recreate service to pick up new config
        $tokenService = new TokenService();

        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'password-token',
                'expires_in' => 900,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $tokenService->getPasswordToken();
        $tokenService->clearPasswordToken();
        $tokenService->getPasswordToken();

        Http::assertSentCount(2);
    }

    #[Test]
    public function it_handles_network_errors()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([], 500),
        ]);

        $this->expectException(EpayException::class);
        $this->tokenService->getToken();
    }

    #[Test]
    public function it_handles_timeout_errors()
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timeout');
        });

        $this->expectException(EpayException::class);
        $this->tokenService->getToken();
    }

    #[Test]
    public function it_uses_production_url_in_prod_environment()
    {
        $this->app['config']->set('epay.env', 'prod');

        // Recreate service to pick up new config
        $tokenService = new TokenService();

        Http::fake([
            'epay-oauth.homebank.kz/*' => Http::response([
                'access_token' => 'prod-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $token = $tokenService->getToken();

        $this->assertEquals('prod-token', $token['access_token']);
        
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'epay-oauth.homebank.kz');
        });
    }
}
