<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Feature;

use Illuminate\Support\Facades\Event;
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;
use NawrasBukhari\Epay\Events\EpayPaymentPending;
use NawrasBukhari\Epay\Events\EpayPaymentRefunded;
use NawrasBukhari\Epay\Tests\TestCase;

class CallbackTest extends TestCase
{
    /** @test */
    public function it_processes_successful_payment_callback()
    {
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'currency' => 'KZT',
            'code' => 'ok',
            'reasonCode' => '00',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        Event::assertDispatched(EpayPaymentSucceeded::class, function ($event) {
            return $event->paymentData['invoiceId'] === '123456';
        });
    }

    /** @test */
    public function it_processes_failed_payment_callback()
    {
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'code' => 'error',
            'reason' => 'Payment declined',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentFailed::class, function ($event) {
            return $event->paymentData['code'] === 'error';
        });
    }

    /** @test */
    public function it_processes_pending_payment_callback()
    {
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'status' => 'PENDING',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentPending::class);
    }

    /** @test */
    public function it_processes_refunded_payment_callback()
    {
        Event::fake();
        config(['epay.validate_signature' => false]);

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'statusName' => 'REFUND',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentRefunded::class);
    }

    /** @test */
    public function it_handles_success_redirect()
    {
        $response = $this->get('/epay/success', [
            'invoiceId' => '123456',
            'amount' => 100,
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('epay::success');
        $response->assertViewHas('data');
    }

    /** @test */
    public function it_handles_failure_redirect()
    {
        $response = $this->get('/epay/failure', [
            'invoiceId' => '123456',
            'reason' => 'Payment declined',
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('epay::failure');
        $response->assertViewHas('data');
    }

    /** @test */
    public function it_handles_callback_without_signature_validation()
    {
        config(['epay.validate_signature' => false]);
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'code' => 'ok',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentSucceeded::class);
    }

    /** @test */
    public function it_handles_callback_errors_gracefully()
    {
        Event::fake();

        // Simulate an error by passing invalid data that might cause issues
        $response = $this->postJson('/epay/callback', [
            'invalid' => 'data',
        ]);

        // Should return 500 on error but handle it gracefully (not crash)
        $response->assertStatus(500);
        $response->assertJson(['success' => false]);
    }

    /** @test */
    public function it_determines_status_from_reason_code()
    {
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'reasonCode' => '00', // Success code
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentSucceeded::class);
    }

    /** @test */
    public function it_determines_status_from_status_field()
    {
        Event::fake();

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456',
            'amount' => 100,
            'status' => 'CHARGED',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentSucceeded::class);
    }
}
