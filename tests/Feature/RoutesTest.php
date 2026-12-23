<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class RoutesTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // What a shop gets when it changes nothing.
        $app['config']->set('epay.api_middleware', []);
    }

    #[Test]
    public function customer_and_invoice_data_is_not_public_by_default(): void
    {
        $this->getJson('/epay/api/transaction/status?invoice_id=123456')->assertNotFound();
        $this->getJson('/epay/api/invoice/status?invoice_id=123456')->assertNotFound();
        $this->postJson('/epay/api/invoice')->assertNotFound();
    }

    #[Test]
    public function the_pay_button_renders_the_way_the_readme_shows(): void
    {
        $html = Blade::render('<x-epay-button :amount="1000" orderId="123456789012" description="Order" /> @stack("scripts")');

        $this->assertStringContainsString('data-order-id="123456789012"', $html);
        $this->assertStringContainsString('data-amount="1000"', $html);
        $this->assertStringContainsString('vendor/epay/epay-widget.js', $html);
    }
}
