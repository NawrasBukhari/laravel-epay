<?php

namespace NawrasBukhari\Epay\Tests\Feature;

use NawrasBukhari\Epay\Services\PaymentService;
use NawrasBukhari\Epay\Services\TokenService;
use NawrasBukhari\Epay\Tests\TestCase;
use Mockery;

class WidgetControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }
    
    protected function mockServices(): void
    {
        $tokenService = Mockery::mock(TokenService::class);
        $this->app->instance(TokenService::class, $tokenService);
    }

    /** @test */
    public function it_can_get_widget_config()
    {
        $this->mockServices();
        $paymentService = Mockery::mock(PaymentService::class);
        
        $paymentService->shouldReceive('getWidgetToken')
            ->once()
            ->andReturn([
                'access_token' => 'widget-token',
                'expires_in' => 7200,
            ]);

        $this->app->instance(PaymentService::class, $paymentService);

        $response = $this->postJson('/epay/api/widget/config', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'widget_js_url',
            'config',
        ]);
    }

    /** @test */
    public function it_validates_widget_request()
    {
        $response = $this->postJson('/epay/api/widget/config', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'invoice_id',
            'amount',
        ]);
    }

    /** @test */
    public function it_validates_invoice_id_length()
    {
        $response = $this->postJson('/epay/api/widget/config', [
            'invoice_id' => '12345', // Too short
            'amount' => 1000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['invoice_id']);
    }

    /** @test */
    public function it_validates_amount_minimum()
    {
        $response = $this->postJson('/epay/api/widget/config', [
            'invoice_id' => '123456789012',
            'amount' => 0, // Too low
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    /** @test */
    public function it_validates_language_options()
    {
        $this->mockServices();
        $paymentService = Mockery::mock(PaymentService::class);
        $this->app->instance(PaymentService::class, $paymentService);

        $response = $this->postJson('/epay/api/widget/config', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
            'language' => 'invalid',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['language']);
    }

    /** @test */
    public function it_handles_service_exceptions()
    {
        $this->mockServices();
        $paymentService = Mockery::mock(PaymentService::class);
        
        $paymentService->shouldReceive('getWidgetToken')
            ->once()
            ->andThrow(new \NawrasBukhari\Epay\Exceptions\EpayException('Token error', 401));

        $this->app->instance(PaymentService::class, $paymentService);

        $response = $this->postJson('/epay/api/widget/config', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
        ]);

        $response->assertStatus(401);
        $response->assertJson(['success' => false]);
    }
}

