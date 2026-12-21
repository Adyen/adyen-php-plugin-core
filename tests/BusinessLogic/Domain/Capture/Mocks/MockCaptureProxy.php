<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Capture\Mocks;

use Adyen\Core\BusinessLogic\Domain\Capture\Models\CaptureRequest;
use Adyen\Core\BusinessLogic\Domain\Capture\Proxies\CaptureProxy;

/**
 * Class MockCaptureProxy
 *
 * @package Adyen\Core\Tests\BusinessLogic\Domain\Capture\Mocks
 */
class MockCaptureProxy implements CaptureProxy
{
    /**
     * @var bool
     */
    private $success;

    /**
     * @var CaptureRequest[]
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
    public function capturePayment(CaptureRequest $request): bool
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
     * @return CaptureRequest[]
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
