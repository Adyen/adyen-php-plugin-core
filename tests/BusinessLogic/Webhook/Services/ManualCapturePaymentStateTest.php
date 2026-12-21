<?php

namespace Adyen\Core\Tests\BusinessLogic\Webhook\Services;

use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\BusinessLogic\Domain\Webhook\Models\Webhook;
use Adyen\Core\BusinessLogic\Webhook\Services\OrderStatusMappingService;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;
use Adyen\Webhook\EventCodes;
use Adyen\Webhook\PaymentStates;

class ManualCapturePaymentStateTest extends BaseTestCase
{
    /**
     * @var OrderStatusMappingService
     */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = TestServiceRegister::getService(OrderStatusMappingService::class);
    }

    public function testManualCaptureAuthorisationIsNotPaid(): void
    {
        $history = new TransactionHistory('reference', CaptureType::manual(), 0, Currency::getDefault());

        $state = $this->service->getNewPaymentState($this->webhook(EventCodes::AUTHORISATION, 'psp1'), $history);

        self::assertSame(PaymentStates::STATE_IN_PROGRESS, $state);
    }

    public function testManualCaptureIsPaidAfterCapture(): void
    {
        $history = new TransactionHistory('reference', CaptureType::manual(), 0, Currency::getDefault());
        $history->add($this->item(EventCodes::AUTHORISATION, PaymentStates::STATE_IN_PROGRESS));

        $state = $this->service->getNewPaymentState($this->webhook(EventCodes::CAPTURE, 'psp2', 'psp1'), $history);

        self::assertSame(PaymentStates::STATE_PAID, $state);
    }

    public function testImmediateCaptureAuthorisationIsPaid(): void
    {
        $history = new TransactionHistory('reference', CaptureType::immediate(), 0, Currency::getDefault());

        $state = $this->service->getNewPaymentState($this->webhook(EventCodes::AUTHORISATION, 'psp1'), $history);

        self::assertSame(PaymentStates::STATE_PAID, $state);
    }

    public function testDelayedCaptureAuthorisationIsPaid(): void
    {
        $history = new TransactionHistory('reference', CaptureType::delayed(), 0, Currency::getDefault());

        $state = $this->service->getNewPaymentState($this->webhook(EventCodes::AUTHORISATION, 'psp1'), $history);

        self::assertSame(PaymentStates::STATE_PAID, $state);
    }

    private function webhook(string $eventCode, string $pspReference, string $originalReference = ''): Webhook
    {
        return new Webhook(
            Amount::fromInt(1000, Currency::getDefault()),
            $eventCode,
            'date',
            'hmac',
            'merchant',
            'reference',
            $pspReference,
            'scheme',
            '',
            true,
            $originalReference,
            0,
            false,
            []
        );
    }

    private function item(string $eventCode, string $state): HistoryItem
    {
        return new HistoryItem(
            'psp1',
            'reference',
            $eventCode,
            $state,
            'date',
            true,
            Amount::fromInt(1000, Currency::getDefault()),
            'scheme',
            0,
            false
        );
    }
}
