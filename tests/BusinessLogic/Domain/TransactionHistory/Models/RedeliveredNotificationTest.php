<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\TransactionHistory\Models;

use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;

/**
 * A merchant reference can be authorised twice, for example by a payment link after a failed first payment. A
 * notification of the first payment that Adyen delivers again must not count toward the second one.
 */
class RedeliveredNotificationTest extends BaseTestCase
{
    private const REFERENCE = 'order-1';

    public function testRedeliveredCaptureOfAnEarlierPaymentIsNotAddedAgain(): void
    {
        $history = $this->historyWithTwoPayments();

        $history->add($this->item('CAPTURE-OF-FIRST', 'CAPTURE', true, 1000));

        static::assertCount(4, $history->collection()->getAll());
        static::assertSame(0, $history->getCapturedAmount()->getValue());
    }

    public function testRedeliveredRefundOfAnEarlierPaymentIsNotAddedAgain(): void
    {
        $history = $this->historyWithTwoPayments();

        $history->add($this->item('REFUND-OF-FIRST', 'REFUND', true, 500));

        static::assertCount(4, $history->collection()->getAll());
        static::assertSame(0, $history->getTotalAmountForEventCode('REFUND')->getValue());
    }

    public function testNewCaptureOfTheCurrentPaymentIsAdded(): void
    {
        $history = $this->historyWithTwoPayments();

        $history->add($this->item('CAPTURE-OF-SECOND', 'CAPTURE', true, 2000));

        static::assertCount(5, $history->collection()->getAll());
        static::assertSame(2000, $history->getCapturedAmount()->getValue());
    }

    private function historyWithTwoPayments(): TransactionHistory
    {
        $history = new TransactionHistory(self::REFERENCE, CaptureType::manual(), 0, Currency::getDefault());
        $history->add($this->item('FIRST', 'AUTHORISATION', true, 1000));
        $history->add($this->item('CAPTURE-OF-FIRST', 'CAPTURE', true, 1000));
        $history->add($this->item('REFUND-OF-FIRST', 'REFUND', true, 500));
        $history->add($this->item('SECOND', 'AUTHORISATION', true, 2000));

        return $history;
    }

    private function item(string $pspReference, string $eventCode, bool $success, int $value): HistoryItem
    {
        return new HistoryItem(
            $pspReference,
            self::REFERENCE,
            $eventCode,
            'paid',
            '2026-12-17T10:00:00+01:00',
            $success,
            Amount::fromInt($value, Currency::getDefault()),
            'scheme',
            0,
            false
        );
    }
}
