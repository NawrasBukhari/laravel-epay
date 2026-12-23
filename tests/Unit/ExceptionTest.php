<?php

namespace NawrasBukhari\Epay\Tests\Unit;

use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ExceptionTest extends TestCase
{
    #[Test]
    public function it_can_create_api_error_exception()
    {
        $exception = EpayException::apiError('Test error', 400);

        $this->assertInstanceOf(EpayException::class, $exception);
        $this->assertEquals('ePay API Error: Test error', $exception->getMessage());
        $this->assertEquals(400, $exception->getCode());
    }

    #[Test]
    public function it_can_create_token_error_exception()
    {
        $exception = EpayException::tokenError('Token expired');

        $this->assertInstanceOf(EpayException::class, $exception);
        $this->assertEquals('ePay Token Error: Token expired', $exception->getMessage());
        $this->assertEquals(401, $exception->getCode());
    }

    #[Test]
    public function it_can_create_validation_error_exception()
    {
        $exception = EpayException::validationError('Invalid input');

        $this->assertInstanceOf(EpayException::class, $exception);
        $this->assertEquals('ePay Validation Error: Invalid input', $exception->getMessage());
        $this->assertEquals(422, $exception->getCode());
    }

    #[Test]
    public function a_bank_result_code_is_not_sent_as_an_http_status()
    {
        $this->assertSame(502, EpayException::apiError('Invoice not found', 102)->httpStatus());
        $this->assertSame(502, EpayException::apiError('No code')->httpStatus());
        $this->assertSame(401, EpayException::tokenError('Denied')->httpStatus());
    }
}

