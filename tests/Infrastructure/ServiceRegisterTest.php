<?php

namespace Adyen\Core\Tests\Infrastructure;

use Adyen\Core\Infrastructure\Exceptions\ServiceNotRegisteredException;
use Adyen\Core\BusinessLogic\Bootstrap\SingleInstance;
use Adyen\Core\Infrastructure\ServiceRegister;
use Adyen\Core\Tests\Infrastructure\Common\CallStack;
use Adyen\Core\Tests\Infrastructure\Common\TestComponents\TestService;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;
use PHPUnit\Framework\TestCase;

class ServiceRegisterTest extends TestCase
{
    /**
     * Test simple registering the service and getting the instance back
     *
     * @throws \InvalidArgumentException
     */
    public function testGetInstance()
    {
        $service = ServiceRegister::getInstance();

        $this->assertInstanceOf(
            '\Adyen\Core\Infrastructure\ServiceRegister',
            $service,
            'Failed to retrieve registered instance of interface.'
        );
    }

    /**
     * Test simple registering the service and getting the instance back
     *
     */
    public function testSimpleRegisterAndGet()
    {
        new TestServiceRegister(
            array(
                TestService::CLASS_NAME => function () {
                    return new TestService('first');
                },
            )
        );

        $result = ServiceRegister::getService(TestService::CLASS_NAME);

        $this->assertInstanceOf(
            TestService::CLASS_NAME,
            $result,
            'Failed to retrieve registered instance of interface.'
        );
    }

    /**
     * Test simple registering the service via static call and getting the instance back
     */
    public function testStaticSimpleRegisterAndGet()
    {
        ServiceRegister::registerService(
            'test 2',
            function () {
                return new TestService('first');
            }
        );

        $result = ServiceRegister::getService(TestService::CLASS_NAME);

        $this->assertInstanceOf(
            TestService::CLASS_NAME,
            $result,
            'Failed to retrieve registered instance of interface.'
        );
    }

    /**
     * Test throwing exception when service is not registered.
     */
    public function testGettingServiceWhenItIsNotRegistered()
    {
        $this->expectException(ServiceNotRegisteredException::class);
        ServiceRegister::getService('SomeService');
    }

    /**
     * Test throwing exception when trying to register service with non callable delegate
     */
    public function testRegisteringServiceWhenDelegateIsNotCallable()
    {
        $this->expectException(\InvalidArgumentException::class);
        new TestServiceRegister(
            array(
                TestService::CLASS_NAME => 'Some non callable string',
            )
        );
    }

    public function testServiceFactoryIsNotInvokedThroughInternalFunction()
    {
        $framesWithoutFile = null;
        ServiceRegister::registerService(
            'call stack service',
            new SingleInstance(function () use (&$framesWithoutFile) {
                $framesWithoutFile = CallStack::framesWithoutFileUntil(
                    'testServiceFactoryIsNotInvokedThroughInternalFunction'
                );

                return new TestService('first');
            })
        );

        ServiceRegister::getService('call stack service');

        $this->assertEquals([], $framesWithoutFile);
    }
}
