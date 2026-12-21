<?php

namespace Adyen\Core\Tests\BusinessLogic\Bootstrap;

use Adyen\Core\BusinessLogic\Bootstrap\StoreScopedInstance;
use Adyen\Core\BusinessLogic\Domain\Multistore\StoreContext;
use PHPUnit\Framework\TestCase;
use stdClass;

class StoreScopedInstanceTest extends TestCase
{
    public function testEachStoreGetsItsOwnInstance(): void
    {
        $created = 0;
        $instance = new StoreScopedInstance(static function () use (&$created) {
            $created++;
            $object = new stdClass();
            $object->storeId = StoreContext::getInstance()->getStoreId();

            return $object;
        });

        $first = StoreContext::doWithStore('1', $instance);
        $second = StoreContext::doWithStore('2', $instance);
        $firstAgain = StoreContext::doWithStore('1', $instance);

        $this->assertSame('1', $first->storeId);
        $this->assertSame('2', $second->storeId);
        $this->assertSame($first, $firstAgain);
        $this->assertSame(2, $created);
    }
}
