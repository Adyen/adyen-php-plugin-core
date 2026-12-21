<?php

namespace Adyen\Core\Tests\Infrastructure\Http;

use Adyen\Core\Infrastructure\Http\CurlHttpClient;
use Adyen\Core\Infrastructure\Http\DTO\Options;
use Adyen\Core\Infrastructure\Http\HttpClient;
use Adyen\Core\Tests\Infrastructure\Common\BaseInfrastructureTestWithServices;
use Adyen\Core\Tests\Infrastructure\Common\TestComponents\TestCurlHttpClient;
use Adyen\Core\Tests\Infrastructure\Common\TestServiceRegister;

class CurlHttpClientTlsTest extends BaseInfrastructureTestWithServices
{
    private const URL = 'https://checkout-test.adyen.com/v70/payments';

    /**
     * @var TestCurlHttpClient
     */
    private $httpClient;

    public function setUp(): void
    {
        parent::setUp();

        $this->httpClient = new TestCurlHttpClient();
        $me = $this;
        TestServiceRegister::registerService(
            HttpClient::CLASS_NAME,
            function () use ($me) {
                return $me->httpClient;
            }
        );
        $this->httpClient->setMockResponses(array(array('status' => 200, 'data' => "HTTP/1.1 200 OK\r\n\r\n{}")));
    }

    public function testCertificateAndHostAreVerified(): void
    {
        $this->httpClient->request(HttpClient::HTTP_METHOD_POST, self::URL);

        $options = $this->httpClient->getCurlOptions();
        $this->assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
    }

    public function testStoredOptionsCannotDisableVerificationOrDowngradeToHttp(): void
    {
        $this->shopConfig->setHttpConfigurationOptions('checkout-test.adyen.com', array(
            new Options(CURLOPT_SSL_VERIFYPEER, false),
            new Options(CURLOPT_SSL_VERIFYHOST, 0),
            new Options(CurlHttpClient::SWITCH_PROTOCOL, true),
        ));

        $this->httpClient->request(HttpClient::HTTP_METHOD_POST, self::URL);

        $options = $this->httpClient->getCurlOptions();
        $this->assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        $this->assertStringStartsWith('https://', $options[CURLOPT_URL]);
    }
}
