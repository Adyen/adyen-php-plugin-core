<?php

namespace Adyen\Core\Tests\BusinessLogic\Bootstrap\Aspect;

use Adyen\Core\Tests\Infrastructure\Common\CallStack;

/**
 * Class CallStackSubject
 *
 * @package Adyen\Core\Tests\BusinessLogic\Bootstrap\Aspect
 */
class CallStackSubject
{
    /**
     * @param string $testMethod
     *
     * @return string[]
     */
    public function collectFramesWithoutFile(string $testMethod): array
    {
        return CallStack::framesWithoutFileUntil($testMethod);
    }
}
