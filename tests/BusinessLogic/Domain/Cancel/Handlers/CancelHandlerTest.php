<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Cancel\Handlers;

use Adyen\Core\BusinessLogic\Domain\Cancel\Handlers\CancelHandler;
use Adyen\Core\BusinessLogic\Domain\Cancel\Proxies\CancelProxy;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\Connection\Repositories\ConnectionSettingsRepository;
use Adyen\Core\BusinessLogic\Domain\Connection\Services\ConnectionService;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\Integration\Store\StoreService;
use Adyen\Core\BusinessLogic\Domain\Refund\Models\RefundRequest;
use Adyen\Core\BusinessLogic\Domain\Refund\Proxies\RefundProxy;
use Adyen\Core\BusinessLogic\Domain\ShopNotifications\Models\ShopEvents;
use Adyen\Core\BusinessLogic\Domain\ShopNotifications\Services\ShopNotificationService;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Exceptions\InvalidMerchantReferenceException;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Services\TransactionHistoryService;
use Adyen\Core\BusinessLogic\Domain\Webhook\Repositories\WebhookConfigRepository;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Core\Tests\BusinessLogic\Domain\Cancel\Mocks\MockCancelProxy;
use Adyen\Core\Tests\BusinessLogic\Domain\Capture\Mocks\MockConnectionService;
use Adyen\Core\Tests\BusinessLogic\Domain\MockComponents\MockStoreService;
use Adyen\Core\Tests\BusinessLogic\Domain\Refund\Mocks\MockRefundProxy;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;
use Adyen\Webhook\EventCodes;
use Adyen\Webhook\PaymentStates;

/**
 * Class CancelHandlerTest
 *
 * @package Adyen\Core\Tests\BusinessLogic\Domain\Cancel\Handlers
 */
class CancelHandlerTest extends BaseTestCase
{
    /**
     * @var TransactionHistoryService
     */
    private $transactionHistoryService;

    /**
     * @var ShopNotificationService
     */
    private $shopNotificationService;

    /**
     * @var MockCancelProxy
     */
    private $proxy;

    /**
     * @var MockRefundProxy
     */
    private $refundProxy;

    /**
     * @var ConnectionService
     */
    private $connectionService;

    /**
     * @var CancelHandler
     */
    private $cancelHandler;


    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->refundProxy = new MockRefundProxy();
        TestServiceRegister::registerService(
            RefundProxy::class,
            function () {
                return $this->refundProxy;
            }
        );

        $this->proxy = new MockCancelProxy();
        TestServiceRegister::registerService(
            CancelProxy::class,
            function () {
                return $this->proxy;
            }
        );
        TestServiceRegister::registerService(
            StoreService::class,
            static function () {
                return new  MockStoreService();
            }
        );

        $this->connectionService = new MockConnectionService(
            TestServiceRegister::getService(ConnectionSettingsRepository::class),
            TestServiceRegister::getService(StoreService::class),
            TestServiceRegister::getService(WebhookConfigRepository::class)
        );

        $this->cancelHandler = TestServiceRegister::getService(CancelHandler::class);
        $this->shopNotificationService = TestServiceRegister::getService(ShopNotificationService::class);
        $this->transactionHistoryService = TestServiceRegister::getService(TransactionHistoryService::class);
        $this->transactionHistoryService->setTransactionHistory($this->mockTransactionHistory());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testShopNotificationAdded(): void
    {
        // Arrange
        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        $notification = $this->shopNotificationService->getNotifications(10, 0);
        self::assertNotEmpty($notification);
        self::assertCount(1, $notification);
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testHistoryItemAdded(): void
    {
        // Arrange
        // Act
        $this->cancelHandler->handle('reference');
        // Assert
        $history = $this->transactionHistoryService->getTransactionHistory('reference');
        self::assertCount(3, $history->collection()->getAll());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testNotificationSuccess(): void
    {
        // Arrange
        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        $notifications = $this->shopNotificationService->getNotifications(10, 0);
        $notification = $notifications[0];

        self::assertEquals('reference', $notification->getOrderId());
        self::assertEquals('mc', $notification->getPaymentMethod());
        self::assertEquals('info', $notification->getSeverity());
        self::assertEquals('Cancellation request has been sent to Adyen.', $notification->getMessage()->getMessage());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testNotificationFail(): void
    {
        // Arrange
        $this->proxy->setMockSuccess(false);
        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        $notifications = $this->shopNotificationService->getNotifications(10, 0);
        $notification = $notifications[0];

        self::assertEquals('reference', $notification->getOrderId());
        self::assertEquals('mc', $notification->getPaymentMethod());
        self::assertEquals('error', $notification->getSeverity());
        self::assertEquals('Cancellation request failed.', $notification->getMessage()->getMessage());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testHistoryItemSuccess(): void
    {
        // Arrange

        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        $history = $this->transactionHistoryService->getTransactionHistory('reference');
        $item = $history->collection()->last();

        self::assertEquals('reference', $item->getMerchantReference());
        self::assertEquals('mc', $item->getPaymentMethod());
        self::assertEquals('cancel1_psp1', $item->getPspReference());
        self::assertEquals(ShopEvents::CANCELLATION_REQUEST, $item->getEventCode());
        self::assertEquals(false, $item->isLive());
        self::assertEquals(true, $item->getStatus());
        self::assertEquals(PaymentStates::STATE_PAID, $item->getPaymentState());
        self::assertEquals(0, $item->getRiskScore());
    }

    /**
     * @dataProvider refundedAmountsProvider
     *
     * @param string $isoCode
     * @param array $modifications
     * @param array $expectedRefunds
     *
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testCancelRefundsOnlyWhatIsLeft(string $isoCode, array $modifications, array $expectedRefunds): void
    {
        // Arrange
        $currency = Currency::fromIsoCode($isoCode);
        $history = $this->orderHistory($currency);
        $history->add($this->historyItem('psp1', EventCodes::AUTHORISATION, Amount::fromInt(10000, $currency)));
        foreach ($modifications as list($pspReference, $eventCode, $value)) {
            $history->add($this->historyItem($pspReference, $eventCode, Amount::fromInt($value, $currency)));
        }
        $this->transactionHistoryService->setTransactionHistory($history);

        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        self::assertEquals($expectedRefunds, $this->requestedRefunds());
    }

    /**
     * @return array
     */
    public function refundedAmountsProvider(): array
    {
        $capture = ['capture1', EventCodes::CAPTURE, 10000];
        $partialRefund = ['refund1', EventCodes::REFUND, 4000];

        return [
            'not captured' => ['EUR', [], []],
            'not refunded' => ['EUR', [$capture], [['psp1', 10000, 'EUR']]],
            'partly refunded' => ['EUR', [$capture, $partialRefund], [['psp1', 6000, 'EUR']]],
            'partly refunded, no minor units' => ['JPY', [$capture, $partialRefund], [['psp1', 6000, 'JPY']]],
            'partly refunded, three minor units' => ['KWD', [$capture, $partialRefund], [['psp1', 6000, 'KWD']]],
            'fully refunded' => ['EUR', [$capture, $partialRefund, ['refund2', EventCodes::REFUND, 6000]], []],
            'full refund failed' => [
                'EUR',
                [$capture, ['refund1', EventCodes::REFUND, 10000], ['refund1', EventCodes::REFUND_FAILED, 10000]],
                [['psp1', 10000, 'EUR']]
            ],
            'second refund failed' => [
                'EUR',
                [
                    $capture,
                    $partialRefund,
                    ['refund2', EventCodes::REFUND, 6000],
                    ['refund2', EventCodes::REFUND_FAILED, 6000]
                ],
                [['psp1', 6000, 'EUR']]
            ],
            'captured part refunded' => [
                'EUR',
                [['capture1', EventCodes::CAPTURE, 4000], $partialRefund],
                []
            ],
            'refund requested, no webhook yet' => [
                'EUR',
                [$capture, ['refund1_psp1', ShopEvents::REFUND_REQUEST, 4000]],
                [['psp1', 10000, 'EUR']]
            ],
        ];
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testCancelRefundsEachPayment(): void
    {
        // Arrange
        $currency = Currency::getDefault();
        $history = $this->orderHistory($currency);
        $history->add($this->historyItem('psp1', EventCodes::AUTHORISATION, Amount::fromInt(10000, $currency)));
        $history->add($this->historyItem('capture1', EventCodes::CAPTURE, Amount::fromInt(10000, $currency)));
        $history->add($this->historyItem('psp2', EventCodes::AUTHORISATION, Amount::fromInt(5000, $currency), 'psp2'));
        $history->add($this->historyItem('capture2', EventCodes::CAPTURE, Amount::fromInt(5000, $currency), 'psp2'));
        $history->add($this->historyItem('refund1', EventCodes::REFUND, Amount::fromInt(4000, $currency)));
        $this->transactionHistoryService->setTransactionHistory($history);

        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        self::assertEquals([['psp1', 6000, 'EUR'], ['psp2', 5000, 'EUR']], $this->requestedRefunds());
    }

    /**
     * @return void
     *
     * @throws InvalidMerchantReferenceException
     */
    public function testCancelWhenHistoryHasDefaultCurrency(): void
    {
        // Arrange
        $currency = Currency::fromIsoCode('USD');
        $history = $this->orderHistory(Currency::getDefault());
        $history->add($this->historyItem('psp1', EventCodes::AUTHORISATION, Amount::fromInt(10000, $currency)));
        $history->add($this->historyItem('capture1', EventCodes::CAPTURE, Amount::fromInt(10000, $currency)));
        $this->transactionHistoryService->setTransactionHistory($history);

        // Act
        $this->cancelHandler->handle('reference');

        // Assert
        self::assertEquals([['psp1', 10000, 'USD']], $this->requestedRefunds());
    }

    /**
     * @return array
     */
    private function requestedRefunds(): array
    {
        return array_map(static function (RefundRequest $request) {
            return [
                $request->getPspReference(),
                $request->getAmount()->getValue(),
                $request->getAmount()->getCurrency()->getIsoCode()
            ];
        }, $this->refundProxy->getRequests());
    }

    /**
     * @param Currency $currency
     *
     * @return TransactionHistory
     *
     * @throws InvalidMerchantReferenceException
     */
    private function orderHistory(Currency $currency): TransactionHistory
    {
        $history = new TransactionHistory('reference', CaptureType::manual(), 0, $currency);
        $history->setOrderPspReference('orderPsp');

        return $history;
    }

    /**
     * @param string $pspReference
     * @param string $eventCode
     * @param Amount $amount
     * @param string $authorizationPspReference
     *
     * @return HistoryItem
     */
    private function historyItem(
        string $pspReference,
        string $eventCode,
        Amount $amount,
        string $authorizationPspReference = 'psp1'
    ): HistoryItem {
        return new HistoryItem(
            $pspReference,
            'reference',
            $eventCode,
            PaymentStates::STATE_PAID,
            'date1',
            true,
            $amount,
            'mc',
            0,
            false,
            $authorizationPspReference,
            CaptureType::manual()
        );
    }

    /**
     * @throws InvalidMerchantReferenceException
     */
    private function mockTransactionHistory(): TransactionHistory
    {
        $history = new TransactionHistory('reference' ,CaptureType::manual());
        $history->add(
            new HistoryItem(
                'psp1',
                'reference',
                EventCodes::AUTHORISATION,
                PaymentStates::STATE_PAID,
                'date1',
                true,
                Amount::fromInt(1, Currency::getDefault()),
                'mc',
                0,
                false
            )
        );
        $history->add(
            new HistoryItem(
                'psp2',
                'reference',
                EventCodes::CAPTURE,
                PaymentStates::STATE_PAID,
                'date1',
                true,
                Amount::fromInt(1, Currency::getDefault()),
                'mc',
                0,
                false
            )
        );

        return $history;
    }
}
