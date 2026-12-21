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

    /**
     * @var \Exception|null
     */
    private $exception;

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

        if ($this->exception !== null) {
            $exception = $this->exception;
            $this->exception = null;

            throw $exception;
        }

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
     * Makes the next call throw, as a timed out request does.
     *
     * @param \Exception $exception
     *
     * @return void
     */
    public function throwOnNextCall(\Exception $exception): void
    {
        $this->exception = $exception;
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
