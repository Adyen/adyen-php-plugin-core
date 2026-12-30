<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Refund\Mocks;

use Adyen\Core\BusinessLogic\Domain\Refund\Models\RefundRequest;
use Adyen\Core\BusinessLogic\Domain\Refund\Proxies\RefundProxy;

/**
 * Class MockRefundProxy
 *
 * @package Adyen\Core\Tests\BusinessLogic\Domain\Refund\Mocks
 */
class MockRefundProxy implements RefundProxy
{
    /**
     * @var bool
     */
    private $success;

    /**
     * @var RefundRequest[]
     */
    private $requests = [];

    public function __construct()
    {
        $this->success = true;
    }

    /**
     * @inheritDoc
     */
    public function refundPayment(RefundRequest $request): bool
    {
        $this->requests[] = $request;

        return $this->success;
    }

    /**
     * @return RefundRequest[]
     */
    public function getRequests(): array
    {
        return $this->requests;
    }

    /**
     * @param bool $success
     *
     * @return void
     */
    public function setMockSuccess(bool $success): void
    {
        $this->success = $success;
    }
}
