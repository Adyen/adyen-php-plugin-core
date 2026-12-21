<?php

namespace Adyen\Core\Tests\BusinessLogic\AdyenAPI\Http;

use Adyen\Core\BusinessLogic\AdyenAPI\AuthorizationAdjustment\Requests\AuthorizationAdjustmentHttpRequest;
use Adyen\Core\BusinessLogic\AdyenAPI\Cancel\Request\CancelHttpRequest;
use Adyen\Core\BusinessLogic\AdyenAPI\Capture\Requests\CaptureHttpRequest;
use Adyen\Core\BusinessLogic\AdyenAPI\Checkout\Recurring\Requests\DisableStoredDetailsRequest;
use Adyen\Core\BusinessLogic\AdyenAPI\Refund\Requests\RefundHttpRequest;
use Adyen\Core\BusinessLogic\Domain\AuthorizationAdjustment\Models\AuthorizationAdjustmentRequest;
use Adyen\Core\BusinessLogic\Domain\Cancel\Models\CancelRequest;
use Adyen\Core\BusinessLogic\Domain\Capture\Models\CaptureRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\ShopperReference;
use Adyen\Core\BusinessLogic\Domain\Refund\Models\RefundRequest;
use PHPUnit\Framework\TestCase;

/**
 * A value placed in the path of an API-key-authenticated Adyen call stays one path segment, whatever characters it
 * holds; the stored payment method reference comes from the storefront request.
 */
class PathSegmentEncodingTest extends TestCase
{
    private const HOSTILE = "abc/../x?shopperReference=other#\n";
    private const ENCODED = 'abc%2F..%2Fx%3FshopperReference%3Dother%23%0A';

    public function testStoredPaymentMethodReferenceIsOnePathSegment(): void
    {
        $request = new DisableStoredDetailsRequest(ShopperReference::parse('shop_1_5'), self::HOSTILE, 'merchant');

        static::assertSame('/storedPaymentMethods/' . self::ENCODED, $request->getEndpoint());
    }

    public function testRegularStoredPaymentMethodReferenceIsUnchanged(): void
    {
        $request = new DisableStoredDetailsRequest(ShopperReference::parse('shop_1_5'), '8415718415172200', 'merchant');

        static::assertSame('/storedPaymentMethods/8415718415172200', $request->getEndpoint());
    }

    public function testPspReferenceIsOnePathSegmentInModificationRequests(): void
    {
        $amount = Amount::fromInt(100, Currency::getDefault());

        static::assertSame(
            '/payments/' . self::ENCODED . '/captures',
            (new CaptureHttpRequest(new CaptureRequest(self::HOSTILE, $amount, 'merchant', 'reference')))->getEndpoint()
        );
        static::assertSame(
            '/payments/' . self::ENCODED . '/refunds',
            (new RefundHttpRequest(new RefundRequest(self::HOSTILE, $amount, 'merchant', 'reference')))->getEndpoint()
        );
        static::assertSame(
            '/payments/' . self::ENCODED . '/cancels',
            (new CancelHttpRequest(new CancelRequest(self::HOSTILE, 'reference', 'merchant')))->getEndpoint()
        );
        static::assertSame(
            '/payments/' . self::ENCODED . '/amountUpdates',
            (new AuthorizationAdjustmentHttpRequest(
                new AuthorizationAdjustmentRequest(self::HOSTILE, $amount, 'merchant', 'reference')
            ))->getEndpoint()
        );
    }
}
