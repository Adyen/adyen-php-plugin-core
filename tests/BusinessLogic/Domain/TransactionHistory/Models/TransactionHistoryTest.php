<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\TransactionHistory\Models;

use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Exceptions\CurrencyMismatchException;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\Payment\Models\AuthorizationType;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Exceptions\InvalidMerchantReferenceException;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Webhook\EventCodes;

/**
 * Class TransactionHistoryTest
 *
 * @package Adyen\Core\Tests\BusinessLogic\Domain\TransactionHistory\Models
 */
class TransactionHistoryTest extends BaseTestCase
{
    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testAddingFirstHistoryItem(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory('merchantRef', CaptureType::manual());
        $item = new HistoryItem(
            'pspRef',
            'merchantRef',
            EventCodes::AUTHORISATION,
            'paymentState',
            'date',
            true,
            Amount::fromInt(1, Currency::getDefault()),
            'paymentMethod',
            0,
            false
        );
        // act
        $transactionHistory->add($item);

        // assert
        self::assertEquals('pspRef', $transactionHistory->getOriginalPspReference());
        self::assertEquals('merchantRef', $transactionHistory->getMerchantReference());
        self::assertEquals('paymentMethod', $transactionHistory->getPaymentMethod());
        self::assertFalse($transactionHistory->collection()->isEmpty());
        self::assertCount(1, $transactionHistory->collection()->getAll());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testAddingHistoryItems(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory('merchantRef', CaptureType::manual());
        $item1 = new HistoryItem(
            'pspRef',
            'merchantRef',
            EventCodes::AUTHORISATION,
            'paymentState',
            'date',
            true,
            Amount::fromInt(1, Currency::getDefault()),
            'paymentMethod',
            0,
            false
        );
        $item2 = new HistoryItem(
            'pspRef2',
            'merchantRef',
            'CODE2',
            'paymentState2',
            'date2',
            true,
            Amount::fromInt(1, Currency::getDefault()),
            'paymentMethod2',
            0,
            false
        );
        $item3 = new HistoryItem(
            'pspRef3',
            'merchantRef',
            'CODE3',
            'paymentState3',
            'date3',
            true,
            Amount::fromInt(1, Currency::getDefault()),
            'paymentMethod3',
            0,
            false
        );
        // act
        $transactionHistory->add($item1);
        $transactionHistory->add($item2);
        $transactionHistory->add($item3);

        // assert
        self::assertEquals('pspRef', $transactionHistory->getOriginalPspReference());
        self::assertEquals('merchantRef', $transactionHistory->getMerchantReference());
        self::assertEquals('paymentMethod', $transactionHistory->getPaymentMethod());
        self::assertFalse($transactionHistory->collection()->isEmpty());
        self::assertCount(3, $transactionHistory->collection()->getAll());
        self::assertEquals($item3, $transactionHistory->collection()->last());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testFiltering(): void
    {
        // arrange
        $transactionHistory = $this->transactionHistory();
        // act
        self::assertCount(1, $transactionHistory->collection()->filterByPspReference('pspRef1')->getAll());
        self::assertCount(5, $transactionHistory->collection()->filterByEventCode('CODE1')->getAll());
        self::assertCount(6, $transactionHistory->collection()->filterByStatus(true)->getAll());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testGetItemByPspReference(): void
    {
        // arrange
        $transactionHistory = $this->transactionHistory();

        // act
        $result = $transactionHistory->collection()->filterByPspReference('pspRef1')->first();

        // assert
        self::assertEquals(
            $result,
            new HistoryItem(
                'pspRef1',
                'merchantRef',
                'CODE1',
                'paymentState',
                'date',
                true,
                Amount::fromInt(1, Currency::getDefault()),
                'paymentMethod',
                0,
                false
            )
        );
    }

    /**
     * @return void
     *
     * @throws CurrencyMismatchException
     * @throws InvalidMerchantReferenceException
     */
    public function testTotalAmount(): void
    {
        // arrange
        $transactionHistory = $this->transactionHistory();

        // act
        $result = $transactionHistory->collection()->getTotalAmount(Currency::getDefault());

        // assert
        self::assertEquals($result, Amount::fromInt(10, Currency::getDefault()));
    }

    /**
     * @return void
     *
     * @throws CurrencyMismatchException
     * @throws InvalidMerchantReferenceException
     */
    public function testTotalAmountByEventCode(): void
    {
        // arrange
        $transactionHistory = $this->transactionHistory();

        // act
        $result = $transactionHistory->getTotalAmountForEventCode('CODE1');

        // assert
        self::assertEquals($result, Amount::fromInt(2, Currency::getDefault()));
    }

    /**
     * @throws CurrencyMismatchException
     * @throws InvalidMerchantReferenceException
     */
    public function testGetCaptureAmount(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory(
            'merchantRef', CaptureType::manual(), 0, Currency::getDefault(),
            AuthorizationType::finalAuthorization(),
            [
                new HistoryItem(
                    'originalPsp',
                    'merchantRef',
                    'AUTHORISATION',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(100, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef1',
                    'merchantRef',
                    'CAPTURE',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef2',
                    'merchantRef',
                    'CAPTURE',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
            ]
        );

        // act
        $result = $transactionHistory->getCapturedAmount();

        // assert
        self::assertEquals($result, Amount::fromInt(2, Currency::getDefault()));
    }

    /**
     * @throws CurrencyMismatchException
     * @throws InvalidMerchantReferenceException
     */
    public function testGetCapturableAmount(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory(
            'merchantRef', CaptureType::manual(), 0, Currency::getDefault(),
            AuthorizationType::preAuthorization(),
            [
                new HistoryItem(
                    'originalPsp',
                    'merchantRef',
                    EventCodes::AUTHORISATION,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(100, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef1',
                    'merchantRef',
                    EventCodes::CAPTURE,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(10, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef2',
                    'merchantRef',
                    EventCodes::CAPTURE,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(10, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
            ]
        );

        // act
        $result = $transactionHistory->getCapturableAmount();

        // assert
        self::assertEquals($result, Amount::fromInt(80, Currency::getDefault()));
    }

    /**
     * @throws CurrencyMismatchException
     * @throws InvalidMerchantReferenceException
     */
    public function testGetCapturableAmountWithAdjustments(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory(
            'merchantRef', CaptureType::manual(), 0, Currency::getDefault(),
            AuthorizationType::preAuthorization(),
            [
                new HistoryItem(
                    'originalPsp',
                    'merchantRef',
                    EventCodes::AUTHORISATION,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(100, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef1',
                    'merchantRef',
                    EventCodes::CAPTURE,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(10, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef2',
                    'merchantRef',
                    EventCodes::AUTHORISATION_ADJUSTMENT,
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(200, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                )
            ]
        );

        // act
        $result = $transactionHistory->getCapturableAmount();

        // assert
        self::assertEquals($result, Amount::fromInt(200, Currency::getDefault()));
    }

    /**
     * @throws InvalidMerchantReferenceException
     */
    public function testGetRetryCountForPSPReference(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory(
            'merchantReference',
            CaptureType::manual(),
            0,
            Currency::getDefault(),
            AuthorizationType::finalAuthorization(),
            [],
            'data',
            'pspReference',
            [],
            [
                'psp1' => 1,
                'psp2' => 2,
                'psp3' => 3,
            ]
        );

        // act
        $transactionHistory->incrementRetryCountForPspReference('psp1');
        $result1 = $transactionHistory->getRetryCountForPSPReference('psp1');
        $result2 = $transactionHistory->getRetryCountForPspReference('psp2');
        $result3 = $transactionHistory->getRetryCountForPspReference('psp3');

        // assert
        self::assertEquals(2, $result1);
        self::assertEquals(2, $result2);
        self::assertEquals(3, $result3);
    }

    /**
     * @throws InvalidMerchantReferenceException
     */
    public function testIncrementRetryCountForPSPReference(): void
    {
        // arrange
        $transactionHistory = new TransactionHistory(
            'merchantReference',
            CaptureType::manual(),
            0,
            Currency::getDefault(),
            AuthorizationType::finalAuthorization(),
            [],
            'data',
            'pspReference',
            [],
            [
                'psp1' => 1,
                'psp2' => 2,
                'psp3' => 3,
            ]
        );

        // act
        $result1 = $transactionHistory->getRetryCountForPspReference('psp1');
        $result2 = $transactionHistory->getRetryCountForPspReference('psp2');
        $result3 = $transactionHistory->getRetryCountForPspReference('psp3');

        // assert
        self::assertEquals(1, $result1);
        self::assertEquals(2, $result2);
        self::assertEquals(3, $result3);
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     * @throws CurrencyMismatchException
     */
    public function testRefundedAmountAfterRefundFailed(): void
    {
        // arrange
        $history = $this->historyWithItems([
            $this->historyItem('originalPsp', EventCodes::AUTHORISATION, 100),
            $this->historyItem('capturePsp', EventCodes::CAPTURE, 100),
            $this->historyItem('refundPsp1', EventCodes::REFUND, 30),
            $this->historyItem('refundPsp2', EventCodes::REFUND, 50)
        ]);
        // act
        $history->add($this->historyItem('refundPsp2', EventCodes::REFUND_FAILED, 50));
        $refundedAfterFailure = $history->getTotalAmountForEventCode(EventCodes::REFUND);
        $history->add($this->historyItem('refundPsp3', EventCodes::REFUND, 70));
        // assert
        self::assertCount(6, $history->collection()->getAll());
        self::assertEquals(Amount::fromInt(30, Currency::getDefault()), $refundedAfterFailure);
        self::assertEquals(
            Amount::fromInt(100, Currency::getDefault()),
            $history->getTotalAmountForEventCode(EventCodes::REFUND)
        );
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     * @throws CurrencyMismatchException
     */
    public function testCapturableAmountAfterCaptureFailed(): void
    {
        // arrange
        $history = $this->historyWithItems([
            $this->historyItem('originalPsp', EventCodes::AUTHORISATION, 100),
            $this->historyItem('capturePsp1', EventCodes::CAPTURE, 100)
        ]);
        // act
        $history->add($this->historyItem('capturePsp1', EventCodes::CAPTURE_FAILED, 100));
        $capturableAfterFailure = $history->getCapturableAmount();
        $history->add($this->historyItem('capturePsp2', EventCodes::CAPTURE, 100));
        // assert
        self::assertEquals(Amount::fromInt(100, Currency::getDefault()), $capturableAfterFailure);
        self::assertEquals(Amount::fromInt(0, Currency::getDefault()), $history->getCapturableAmount());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     * @throws CurrencyMismatchException
     */
    public function testCapturableAmountAfterAdjustmentAndCaptureFailed(): void
    {
        // arrange
        $history = $this->historyWithItems([
            $this->historyItem('originalPsp', EventCodes::AUTHORISATION, 100),
            $this->historyItem('adjustmentPsp', EventCodes::AUTHORISATION_ADJUSTMENT, 150),
            $this->historyItem('capturePsp', EventCodes::CAPTURE, 60)
        ]);
        // act
        $history->add($this->historyItem('capturePsp', EventCodes::CAPTURE_FAILED, 60));
        // assert
        self::assertEquals(Amount::fromInt(150, Currency::getDefault()), $history->getCapturableAmount());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     * @throws CurrencyMismatchException
     */
    public function testRepeatedFailedItemIsAddedOnce(): void
    {
        // arrange
        $history = $this->historyWithItems([
            $this->historyItem('originalPsp', EventCodes::AUTHORISATION, 100),
            $this->historyItem('refundPsp', EventCodes::REFUND, 100)
        ]);
        // act
        $history->add($this->historyItem('refundPsp', EventCodes::REFUND_FAILED, 100));
        $history->add($this->historyItem('refundPsp', EventCodes::REFUND_FAILED, 100));
        $history->add($this->historyItem('refundPsp', EventCodes::REFUND, 100));
        // assert
        self::assertCount(3, $history->collection()->getAll());
        self::assertEquals(
            Amount::fromInt(0, Currency::getDefault()),
            $history->getTotalAmountForEventCode(EventCodes::REFUND)
        );
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     * @throws CurrencyMismatchException
     */
    public function testRefundFailedWithoutRefund(): void
    {
        // arrange
        $history = $this->historyWithItems([
            $this->historyItem('originalPsp', EventCodes::AUTHORISATION, 100)
        ]);
        // act
        $history->add($this->historyItem('refundPsp', EventCodes::REFUND_FAILED, 100));
        // assert
        self::assertCount(2, $history->collection()->getAll());
        self::assertEquals(
            Amount::fromInt(0, Currency::getDefault()),
            $history->getTotalAmountForEventCode(EventCodes::REFUND)
        );
    }

    /**
     * @param HistoryItem[] $items
     *
     * @return TransactionHistory
     *
     * @throws InvalidMerchantReferenceException
     */
    private function historyWithItems(array $items): TransactionHistory
    {
        return new TransactionHistory('merchantRef', CaptureType::manual(), 0, Currency::getDefault(),
            AuthorizationType::preAuthorization(), $items);
    }

    /**
     * @param string $pspReference
     * @param string $eventCode
     * @param int $amount
     *
     * @return HistoryItem
     */
    private function historyItem(string $pspReference, string $eventCode, int $amount): HistoryItem
    {
        return new HistoryItem(
            $pspReference,
            'merchantRef',
            $eventCode,
            'paymentState',
            'date',
            true,
            Amount::fromInt($amount, Currency::getDefault()),
            'paymentMethod',
            0,
            false
        );
    }

    /**
     * @return TransactionHistory
     *
     * @throws InvalidMerchantReferenceException
     */
    private function transactionHistory(): TransactionHistory
    {
        return new TransactionHistory('merchantRef', CaptureType::manual(), 0, Currency::getDefault(),
            AuthorizationType::finalAuthorization(),
            [
                new HistoryItem(
                    'originalPsp',
                    'merchantRef',
                    'CODE1',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef1',
                    'merchantRef',
                    'CODE1',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef2',
                    'merchantRef',
                    'CODE1',
                    'paymentState',
                    'date',
                    false,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef3',
                    'merchantRef',
                    'CODE2',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef4',
                    'merchantRef',
                    'CODE2',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef5',
                    'merchantRef',
                    'CODE1',
                    'paymentState',
                    'date',
                    false,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod3',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef6',
                    'merchantRef',
                    'CODE1',
                    'paymentState2',
                    'date',
                    false,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef7',
                    'merchantRef',
                    'CODE3',
                    'paymentState',
                    'date',
                    false,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef8',
                    'merchantRef',
                    'CODE3',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                ),
                new HistoryItem(
                    'pspRef9',
                    'merchantRef',
                    'CODE6',
                    'paymentState',
                    'date',
                    true,
                    Amount::fromInt(1, Currency::getDefault()),
                    'paymentMethod',
                    0,
                    false
                )
            ]);
    }
}
