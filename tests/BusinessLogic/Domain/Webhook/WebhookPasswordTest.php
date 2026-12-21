<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Webhook;

use Adyen\Core\BusinessLogic\Domain\Integration\Webhook\WebhookUrlService;
use Adyen\Core\BusinessLogic\Domain\Merchant\Models\Merchant;
use Adyen\Core\BusinessLogic\Domain\Merchant\Proxies\MerchantProxy;
use Adyen\Core\BusinessLogic\Domain\Webhook\Models\WebhookConfig;
use Adyen\Core\BusinessLogic\Domain\Webhook\Models\WebhookRequest;
use Adyen\Core\BusinessLogic\Domain\Webhook\Proxies\WebhookProxy;
use Adyen\Core\BusinessLogic\Domain\Webhook\Services\WebhookRegistrationService;
use PHPUnit\Framework\TestCase;

class WebhookPasswordTest extends TestCase
{
    private const URL = 'https://shop.example.com/adyen/webhook';

    public function testNewWebhookGetsRandomPasswordWithoutMerchantId(): void
    {
        $proxy = $this->createMock(WebhookProxy::class);
        $proxy->method('getWebhookURLs')->willReturn([]);
        $proxy->method('registerWebhook')->willReturnCallback(
            static function (string $merchantId, WebhookRequest $request) {
                return new WebhookConfig('WBHK1', $merchantId, true, 'user', '');
            }
        );

        $first = $this->createService($proxy)->registerWebhook('MerchantAccount1')->getPassword();
        $second = $this->createService($proxy)->registerWebhook('MerchantAccount1')->getPassword();

        $this->assertMatchesRandomPassword($first);
        $this->assertNotSame($first, $second);
    }

    public function testUpdatedWebhookGetsRandomPasswordWithoutMerchantId(): void
    {
        // updateWebhook() reads the existing configuration through a method of the HTTP proxy outside the interface.
        $proxy = $this->getMockBuilder(WebhookProxy::class)
            ->addMethods(['getWebhookConfigFromUrl'])
            ->getMockForAbstractClass();
        $proxy->method('getWebhookURLs')->willReturn([self::URL]);
        $proxy->method('getWebhookConfigFromUrl')->willReturn(['id' => 'WBHK1', 'username' => 'user', 'active' => true]);

        $password = $this->createService($proxy)->registerWebhook('MerchantAccount1')->getPassword();

        $this->assertMatchesRandomPassword($password);
    }

    private function assertMatchesRandomPassword(string $password): void
    {
        $this->assertSame(1, preg_match('/^[0-9a-f]{32}$/', $password), $password);
        $this->assertStringNotContainsString('MerchantAccount1', $password);
    }

    private function createService(WebhookProxy $proxy): WebhookRegistrationService
    {
        $merchantProxy = $this->createMock(MerchantProxy::class);
        $merchantProxy->method('getMerchantById')->willReturn(new Merchant('MerchantAccount1', 'Merchant', 'prefix', 'Company'));
        $urlService = $this->createMock(WebhookUrlService::class);
        $urlService->method('getWebhookUrl')->willReturn(self::URL);

        return new WebhookRegistrationService($proxy, $merchantProxy, $urlService);
    }
}
