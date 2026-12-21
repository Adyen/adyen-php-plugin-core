<?php

namespace Adyen\Core\BusinessLogic\AdyenAPI\Checkout\Recurring\Requests;

use Adyen\Core\BusinessLogic\AdyenAPI\Http\Requests\HttpRequest;
use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\ShopperReference;

/**
 * Class DisableStoredDetailsRequest
 *
 * @package Adyen\Core\BusinessLogic\AdyenAPI\Recurring\StoredDetails\Requests
 */
class DisableStoredDetailsRequest extends HttpRequest
{
    /**
     * @var ShopperReference
     */
    private $shopperReference;
    /**
     * @var string
     */
    private $detailReference;
    /**
     * @var string
     */
    private $merchant;

    /**
     * @param ShopperReference $shopperReference
     * @param string $detailReference
     * @param string $merchant
     */
    public function __construct(ShopperReference $shopperReference, string $detailReference, string $merchant)
    {
        $this->shopperReference = $shopperReference;
        $this->detailReference = $detailReference;
        $this->merchant = $merchant;

        // The reference comes from the storefront request and is encoded so it stays one path segment and cannot
        // change the path or the shopperReference query of the API-key-authenticated call.
        parent::__construct(
            '/storedPaymentMethods/' . rawurlencode($this->detailReference),
            [],
            $this->transformQueryParameters()
        );
    }

    /**
     * @return array
     */
    public function transformQueryParameters(): array
    {
        return [
            'shopperReference' => (string)$this->shopperReference,
            'merchantAccount' => $this->merchant,
        ];
    }
}
