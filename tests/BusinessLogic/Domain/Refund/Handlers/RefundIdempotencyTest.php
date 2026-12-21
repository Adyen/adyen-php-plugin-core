<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Refund\Handlers;

use Adyen\Core\BusinessLogic\AdyenAPI\Refund\Requests\RefundHttpRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\Refund\Handlers\RefundHandler;
use Adyen\Core\BusinessLogic\Domain\Refund\Models\RefundRequest;
use Adyen\Core\BusinessLogic\Domain\Refund\Proxies\RefundProxy;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Services\TransactionHistoryService;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Core\Tests\BusinessLogic\Domain\Refund\Mocks\MockRefundProxy;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;
use Adyen\Webhook\EventCodes;
use Adyen\Webhook\PaymentStates;
use Exception;

class RefundIdempotencyTest extends BaseTestCase
{
    /**
     * @var MockRefundProxy
     */
    private $proxy;

    /**
     * @var RefundHandler
     */
    private $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->proxy = new MockRefundProxy();
        TestServiceRegister::registerService(
            RefundProxy::class,
            function () {
                return $this->proxy;
            }
        );
        $this->handler = TestServiceRegister::getService(RefundHandler::class);

        $history = new TransactionHistory('reference', CaptureType::immediate());
        $history->add(new HistoryItem(
            'originalPsp',
            'reference',
            EventCodes::AUTHORISATION,
            PaymentStates::STATE_PAID,
            'date',
            true,
            Amount::fromInt(1000, Currency::getDefault()),
            'scheme',
            0,
            false
        ));
        TestServiceRegister::getService(TransactionHistoryService::class)->setTransactionHistory($history);
    }

    public function testRetryAfterTimeoutSendsTheSameKey(): void
    {
        $this->proxy->throwOnNextCall(new Exception('timeout'));
        try {
            $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));
        } catch (Exception $e) {
        }
        $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));

        $requests = $this->proxy->getRequests();
        self::assertCount(2, $requests);
        self::assertNotSame('', $requests[0]->getIdempotencyKey());
        self::assertSame($requests[0]->getIdempotencyKey(), $requests[1]->getIdempotencyKey());
    }

    public function testNextRefundAfterSuccessfulOneSendsANewKey(): void
    {
        $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));
        $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));

        $requests = $this->proxy->getRequests();
        self::assertNotSame($requests[0]->getIdempotencyKey(), $requests[1]->getIdempotencyKey());
    }

    public function testKeyIsSentAsHeader(): void
    {
        $request = new RefundRequest('psp', Amount::fromInt(100, Currency::getDefault()), 'merchant', 'reference', 'key-1');

        $headers = (new RefundHttpRequest($request))->getHeaders();

        self::assertSame('Idempotency-Key: key-1', $headers['Idempotency-Key'] ?? null);
    }
}
