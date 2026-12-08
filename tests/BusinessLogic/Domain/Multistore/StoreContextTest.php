<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Multistore;

use Adyen\Core\BusinessLogic\Domain\Multistore\StoreContext;
use Adyen\Core\Tests\Infrastructure\Common\CallStack;
use PHPUnit\Framework\TestCase;

/**
 * Class StoreContextTest
 *
 * @package Adyen\Core\Tests\BusinessLogic\Domain\Multistore
 */
class StoreContextTest extends TestCase
{
    public function testCallbackRunsWithStoreIdAndRestoresPreviousStoreId(): void
    {
        $storeIdInCallback = null;

        $result = StoreContext::doWithStore('2', static function () use (&$storeIdInCallback) {
            $storeIdInCallback = StoreContext::getInstance()->getStoreId();

            return 'result';
        });

        self::assertEquals('2', $storeIdInCallback);
        self::assertEquals('result', $result);
        self::assertEquals('', StoreContext::getInstance()->getStoreId());
    }

    public function testParamsArePassedToCallback(): void
    {
        $result = StoreContext::doWithStore('1', static function (string $first, int $second) {
            return $first . $second;
        }, ['a', 5]);

        self::assertEquals('a5', $result);
    }

    public function testCallbackIsNotInvokedThroughInternalFunction(): void
    {
        $framesWithoutFile = StoreContext::doWithStore('1', static function () {
            return CallStack::framesWithoutFileUntil('testCallbackIsNotInvokedThroughInternalFunction');
        });

        self::assertEquals([], $framesWithoutFile);
    }

    public function testMethodCallbackIsNotInvokedThroughInternalFunction(): void
    {
        $framesWithoutFile = StoreContext::doWithStore('1', [$this, 'collectFramesWithoutFile']);

        self::assertEquals([], $framesWithoutFile);
    }

    /**
     * @return string[]
     */
    public function collectFramesWithoutFile(): array
    {
        return CallStack::framesWithoutFileUntil('testMethodCallbackIsNotInvokedThroughInternalFunction');
    }
}
