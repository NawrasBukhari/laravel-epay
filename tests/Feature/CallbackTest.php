<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;
use NawrasBukhari\Epay\Events\EpayPaymentPending;
use NawrasBukhari\Epay\Events\EpayPaymentRefunded;
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * The bank answers in these tests have the shape its test system returned on 23 December 2026.
 */
class CallbackTest extends TestCase
{
    private const EVENTS = [
        EpayPaymentSucceeded::class,
        EpayPaymentFailed::class,
        EpayPaymentPending::class,
        EpayPaymentRefunded::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['epay.retry_delay' => 0]);
        Event::fake(self::EVENTS);
    }

    private function bankSays(string $resultCode, ?array $transaction, int $status = 200): void
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response(['access_token' => 'token', 'expires_in' => '1200']),
            'test-epay-api.epayment.kz/*' => Http::response([
                'resultCode' => $resultCode,
                'resultMessage' => '',
                'transaction' => $transaction,
            ], $status),
        ]);
    }

    private static function transaction(string $statusName, float $amount = 800): array
    {
        return [
            'id' => 'a1bd0589-3ac9-4a2e-a31d-67a33f453a2b',
            'invoiceID' => '33456850',
            'amount' => $amount,
            'currency' => 'KZT',
            'statusName' => $statusName,
            'reasonCode' => '0',
            'reason' => 'Successfully',
        ];
    }

    private function assertNothingAnnounced(): void
    {
        foreach (self::EVENTS as $event) {
            Event::assertNotDispatched($event);
        }
    }

    #[Test]
    public function a_forged_success_does_not_mark_an_unpaid_order_as_paid(): void
    {
        $this->bankSays('102', null);

        $this->postJson('/epay/callback', [
            'invoiceId' => '33456850',
            'amount' => 800,
            'code' => 'ok',
            'reasonCode' => '00',
            'status' => 'CHARGED',
        ])->assertStatus(503);

        $this->assertNothingAnnounced();
    }

    #[Test]
    public function the_amount_comes_from_the_bank_and_not_from_the_request(): void
    {
        $this->bankSays('100', self::transaction('CHARGE', 1));

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'amount' => 800, 'code' => 'ok'])->assertOk();

        Event::assertDispatched(
            EpayPaymentSucceeded::class,
            fn (EpayPaymentSucceeded $event): bool => $event->paymentData['amount'] === 1
                && $event->paymentData['invoiceId'] === '33456850'
        );
    }

    /** @return array<string, array{string, class-string}> */
    public static function bankStatuses(): array
    {
        return [
            'charged' => ['CHARGE', EpayPaymentSucceeded::class],
            'money held, not taken' => ['AUTH', EpayPaymentPending::class],
            'card check only' => ['VERIFIED', EpayPaymentPending::class],
            'cancelled, reason code 0' => ['CANCEL_OLD', EpayPaymentFailed::class],
            'rejected' => ['REJECT', EpayPaymentFailed::class],
            'refunded' => ['REFUND', EpayPaymentRefunded::class],
            'something new' => ['NEVER_SEEN', EpayPaymentPending::class],
        ];
    }

    #[Test]
    #[DataProvider('bankStatuses')]
    public function the_bank_decides_the_status(string $statusName, string $expected): void
    {
        $this->bankSays('100', self::transaction($statusName));

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'code' => 'ok'])->assertOk();

        foreach (self::EVENTS as $event) {
            $event === $expected ? Event::assertDispatchedTimes($event, 1) : Event::assertNotDispatched($event);
        }
    }

    #[Test]
    public function a_failure_the_bank_has_no_payment_for_is_a_failure(): void
    {
        $this->bankSays('102', null);

        $this->postJson('/epay/callback', ['invoiceId' => '33456910', 'code' => 'error'])->assertOk();

        Event::assertDispatched(EpayPaymentFailed::class);
    }

    #[Test]
    public function a_forged_failure_does_not_undo_a_paid_order(): void
    {
        $this->bankSays('100', self::transaction('CHARGE'));

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'code' => 'error'])->assertOk();

        Event::assertNotDispatched(EpayPaymentFailed::class);
        Event::assertDispatched(EpayPaymentSucceeded::class);
    }

    #[Test]
    public function an_answer_about_another_invoice_is_refused(): void
    {
        $this->bankSays('100', ['invoiceID' => '99999999'] + self::transaction('CHARGE'));

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'code' => 'ok'])->assertStatus(503);

        $this->assertNothingAnnounced();
    }

    #[Test]
    public function nothing_is_announced_while_the_bank_cannot_be_reached(): void
    {
        $this->bankSays('', null, 500);

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'code' => 'ok'])->assertStatus(503);

        $this->assertNothingAnnounced();
    }

    #[Test]
    public function it_asks_again_when_the_bank_has_not_recorded_the_payment_yet(): void
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response(['access_token' => 'token', 'expires_in' => '1200']),
            'test-epay-api.epayment.kz/*' => Http::sequence()
                ->push(['resultCode' => '102', 'resultMessage' => 'try again later', 'transaction' => null])
                ->push(['resultCode' => '100', 'resultMessage' => 'SUCCESS', 'transaction' => self::transaction('CHARGE')]),
        ]);

        $this->postJson('/epay/callback', ['invoiceId' => '33456850', 'code' => 'ok'])->assertOk();

        Event::assertDispatched(EpayPaymentSucceeded::class);
    }

    /** @return array<string, array{mixed}> */
    public static function badInvoiceIds(): array
    {
        return [
            'missing' => [null],
            'a path' => ['../../invoice'],
            'an array' => [['33456850']],
            'too short' => ['12345'],
            'ends with a new line' => ["33456850\n1"],
        ];
    }

    #[Test]
    #[DataProvider('badInvoiceIds')]
    public function an_invoice_number_that_cannot_be_real_never_reaches_the_bank(mixed $invoiceId): void
    {
        Http::fake();

        $this->postJson('/epay/callback', ['invoiceId' => $invoiceId, 'code' => 'ok'])->assertStatus(422);

        Http::assertNothingSent();
    }

    #[Test]
    public function the_bank_can_post_without_a_session_or_csrf_token(): void
    {
        $middleware = app('router')->getRoutes()->getByName('epay.callback')->gatherMiddleware();

        $this->assertNotContains('web', $middleware);
        $this->assertContains('throttle:300,1', $middleware);
    }

    #[Test]
    public function it_shows_the_success_and_failure_pages(): void
    {
        $this->get('/epay/success?invoiceId=123456&amount=100')->assertOk()->assertViewIs('epay::success');
        $this->get('/epay/failure?invoiceId=123456')->assertOk()->assertViewIs('epay::failure');
    }
}
