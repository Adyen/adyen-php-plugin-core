<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Capture\Handlers;

use Adyen\Core\BusinessLogic\AdyenAPI\Capture\Requests\CaptureHttpRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Currency;
use Adyen\Core\BusinessLogic\Domain\GeneralSettings\Models\CaptureType;
use Adyen\Core\BusinessLogic\Domain\Capture\Handlers\CaptureHandler;
use Adyen\Core\BusinessLogic\Domain\Capture\Models\CaptureRequest;
use Adyen\Core\BusinessLogic\Domain\Capture\Proxies\CaptureProxy;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\HistoryItem;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Models\TransactionHistory;
use Adyen\Core\BusinessLogic\Domain\TransactionHistory\Services\TransactionHistoryService;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Core\Tests\BusinessLogic\Domain\Capture\Mocks\MockCaptureProxy;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;
use Adyen\Webhook\EventCodes;
use Adyen\Webhook\PaymentStates;
use Exception;

class CaptureIdempotencyTest extends BaseTestCase
{
    /**
     * @var MockCaptureProxy
     */
    private $proxy;

    /**
     * @var CaptureHandler
     */
    private $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->proxy = new MockCaptureProxy();
        TestServiceRegister::registerService(
            CaptureProxy::class,
            function () {
                return $this->proxy;
            }
        );
        $this->handler = TestServiceRegister::getService(CaptureHandler::class);

        $history = new TransactionHistory('reference', CaptureType::manual());
        $history->add(new HistoryItem(
            'originalPsp',
            'reference',
            EventCodes::AUTHORISATION,
            PaymentStates::STATE_AUTHORIZED,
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

    public function testNextCaptureAfterSuccessfulOneSendsANewKey(): void
    {
        $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));
        $this->handler->handle('reference', Amount::fromInt(100, Currency::getDefault()));

        $requests = $this->proxy->getRequests();
        self::assertNotSame($requests[0]->getIdempotencyKey(), $requests[1]->getIdempotencyKey());
    }

    public function testKeyIsSentAsHeader(): void
    {
        $request = new CaptureRequest('psp', Amount::fromInt(100, Currency::getDefault()), 'merchant', 'reference', 'key-1');

        $headers = (new CaptureHttpRequest($request))->getHeaders();

        self::assertSame('Idempotency-Key: key-1', $headers['Idempotency-Key'] ?? null);
    }
}
