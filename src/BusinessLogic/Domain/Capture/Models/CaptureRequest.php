<?php

namespace Adyen\Core\BusinessLogic\Domain\Capture\Models;

use Adyen\Core\BusinessLogic\Domain\Checkout\PaymentRequest\Models\Amount\Amount;

/**
 * Class CaptureRequest
 *
 * @package Adyen\Core\BusinessLogic\Domain\Capture\Models
 */
class CaptureRequest
{
    /**
     * @var string
     */
    private $pspReference;

    /**
     * @var Amount
     */
    private $amount;

    /**
     * @var string
     */
    private $merchantAccount;

    /**
     * @var string
     */
    private $merchantReference;

    /**
     * @var string
     */
    private $idempotencyKey;

    /**
     * @param string $pspReference
     * @param Amount $amount
     * @param string $merchantAccount
     * @param string $merchantReference
     * @param string $idempotencyKey Same value for a retry of the same request, so Adyen executes it only once.
     */
    public function __construct(
        string $pspReference,
        Amount $amount,
        string $merchantAccount,
        string $merchantReference,
        string $idempotencyKey = ''
    )
    {
        $this->pspReference = $pspReference;
        $this->amount = $amount;
        $this->merchantAccount = $merchantAccount;
        $this->merchantReference = $merchantReference;
        $this->idempotencyKey = $idempotencyKey;
    }

    /**
     * @return string
     */
    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    /**
     * @return string
     */
    public function getPspReference(): string
    {
        return $this->pspReference;
    }

    /**
     * @return Amount
     */
    public function getAmount(): Amount
    {
        return $this->amount;
    }

    /**
     * @return string
     */
    public function getMerchantAccount(): string
    {
        return $this->merchantAccount;
    }

    /**
     * @return string
     */
    public function getMerchantReference(): string
    {
        return $this->merchantReference;
    }
}
