<?php

namespace Adyen\Core\Tests\BusinessLogic\CheckoutAPI\PaymentRequest;

use Adyen\Core\BusinessLogic\CheckoutAPI\PaymentRequest\Response\UpdatePaymentDetailsResponse;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\ResultCode;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\UpdatePaymentDetailsResult;
use PHPUnit\Framework\TestCase;

class UpdatePaymentDetailsResponseTest extends TestCase
{
    public function testMerchantReferenceOfThePaymentIsExposed(): void
    {
        $response = new UpdatePaymentDetailsResponse(
            new UpdatePaymentDetailsResult(ResultCode::authorised(), 'PSP1', '', 'order-reference-1')
        );

        $this->assertSame('order-reference-1', $response->getMerchantReference());
    }
}
