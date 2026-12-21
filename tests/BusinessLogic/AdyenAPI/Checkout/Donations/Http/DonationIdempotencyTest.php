<?php

namespace Adyen\Core\Tests\BusinessLogic\AdyenAPI\Checkout\Donations\Http;

use Adyen\Core\BusinessLogic\AdyenAPI\Checkout\Donations\Requests\DonationHttpRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\AdyenGiving\Models\DonationRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use PHPUnit\Framework\TestCase;

/**
 * A payment allows one donation. Parallel donation requests for one payment carry the same key, so the provider
 * runs only one of them.
 */
class DonationIdempotencyTest extends TestCase
{
    public function testDonationsForOnePaymentShareTheKey(): void
    {
        $first = $this->headers('991559660454807J', 100);
        $second = $this->headers('991559660454807J', 500);

        self::assertArrayHasKey('Idempotency-Key', $first);
        self::assertSame($first['Idempotency-Key'], $second['Idempotency-Key']);
    }

    public function testDonationsForDifferentPaymentsHaveDifferentKeys(): void
    {
        self::assertNotSame(
            $this->headers('991559660454807J', 100)['Idempotency-Key'] ?? null,
            $this->headers('881559660454807K', 100)['Idempotency-Key'] ?? null
        );
    }

    /**
     * @param string $pspReference
     * @param int $value
     *
     * @return array
     */
    private function headers(string $pspReference, int $value): array
    {
        return (new DonationHttpRequest(new DonationRequest(
            'DONATION_TOKEN',
            Amount::fromInt($value, Currency::fromIsoCode('EUR')),
            'scheme',
            $pspReference,
            'CHARITY_ACCOUNT',
            'TEST',
            'https://example.test/webhook'
        )))->getHeaders();
    }
}
