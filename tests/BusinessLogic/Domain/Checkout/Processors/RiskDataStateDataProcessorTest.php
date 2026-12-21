<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Checkout\Processors;

use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Factory\PaymentRequestBuilder;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\DataBag;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\PaymentMethodCode;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\RiskData;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\StartTransactionRequestContext;
use Adyen\Core\BusinessLogic\Domain\Checkout\Processors\PaymentRequest\StateDataProcessors\RiskDataStateDataProcessor;
use PHPUnit\Framework\TestCase;

class RiskDataStateDataProcessorTest extends TestCase
{
    public function testOnlyClientDataIsTakenFromShopperStateData(): void
    {
        $builder = new PaymentRequestBuilder();
        $context = new StartTransactionRequestContext(
            PaymentMethodCode::scheme(),
            Amount::fromInt(1000, Currency::getDefault()),
            'reference',
            'https://example.com/return',
            new DataBag([
                'riskData' => [
                    'clientData' => 'device-fingerprint',
                    'fraudOffset' => -100,
                    'profileReference' => 'LenientProfile',
                    'customFields' => ['trusted' => 'yes'],
                ],
            ]),
            new DataBag([])
        );

        (new RiskDataStateDataProcessor())->process($builder, $context);

        $riskData = $this->getRiskData($builder);
        $this->assertSame('device-fingerprint', $riskData->getClientData());
        $this->assertSame(0, $riskData->getFraudOffset());
        $this->assertSame('', $riskData->getProfileReference());
        $this->assertSame([], $riskData->getCustomFields());
    }

    private function getRiskData(PaymentRequestBuilder $builder): RiskData
    {
        $property = new \ReflectionProperty(PaymentRequestBuilder::class, 'riskData');
        $property->setAccessible(true);

        return $property->getValue($builder);
    }
}
