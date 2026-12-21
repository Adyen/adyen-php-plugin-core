<?php

namespace Adyen\Core\Tests\BusinessLogic\AdminAPI\Connection;

use Adyen\Core\BusinessLogic\AdminAPI\Connection\Request\ConnectionRequest;
use Adyen\Core\BusinessLogic\AdminAPI\Connection\Response\ConnectionSettingsResponse;
use Adyen\Core\BusinessLogic\Domain\Connection\Models\ConnectionData;
use Adyen\Core\BusinessLogic\Domain\Connection\Models\ConnectionSettings;
use Adyen\Core\BusinessLogic\Domain\Connection\Repositories\ConnectionSettingsRepository;
use Adyen\Core\BusinessLogic\Domain\Multistore\StoreContext;
use Adyen\Core\Tests\BusinessLogic\Common\BaseTestCase;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;

class ApiKeyMaskingTest extends BaseTestCase
{
    private const STORED_KEY = 'AQEyhmfxStoredSecretApiKey0123456789wxyz';

    protected function setUp(): void
    {
        parent::setUp();

        StoreContext::doWithStore('1', function () {
            TestServiceRegister::getService(ConnectionSettingsRepository::class)->setConnectionSettings(
                new ConnectionSettings('1', 'test', new ConnectionData(self::STORED_KEY, 'Merchant1'), null)
            );
        });
    }

    public function testResponseDoesNotContainTheApiKey(): void
    {
        $settings = StoreContext::doWithStore('1', function () {
            return TestServiceRegister::getService(ConnectionSettingsRepository::class)->getConnectionSettings();
        });

        $response = (new ConnectionSettingsResponse($settings))->toArray();

        self::assertStringNotContainsString('StoredSecret', json_encode($response));
        self::assertStringEndsWith('wxyz', $response['testData']['apiKey']);
    }

    public function testMaskedKeyFromTheFormKeepsTheStoredKey(): void
    {
        $settings = StoreContext::doWithStore('1', function () {
            return TestServiceRegister::getService(ConnectionSettingsRepository::class)->getConnectionSettings();
        });
        $masked = (new ConnectionSettingsResponse($settings))->toArray()['testData']['apiKey'];

        $domain = StoreContext::doWithStore('1', function () use ($masked) {
            return (new ConnectionRequest('1', 'test', $masked, 'Merchant2', null, null))->transformToDomainModel();
        });

        self::assertSame(self::STORED_KEY, $domain->getTestData()->getApiKey());
        self::assertSame('Merchant2', $domain->getTestData()->getMerchantId());
    }

    public function testNewKeyFromTheFormReplacesTheStoredKey(): void
    {
        $domain = StoreContext::doWithStore('1', function () {
            return (new ConnectionRequest('1', 'test', 'AQEnewKey', 'Merchant1', null, null))->transformToDomainModel();
        });

        self::assertSame('AQEnewKey', $domain->getTestData()->getApiKey());
    }
}
