<?php

namespace Adyen\Core\BusinessLogic\Bootstrap;

use Adyen\Core\BusinessLogic\Domain\Multistore\StoreContext;

/**
 * Class StoreScopedInstance
 *
 * Creates one instance per store of the current StoreContext. A service that holds an Adyen API proxy is bound to
 * the API key, merchant account and endpoint of one store, so one process that handles several stores must not
 * share it between them.
 *
 * @package Adyen\Core\BusinessLogic\Bootstrap
 */
class StoreScopedInstance
{
    /**
     * @var array<string, mixed>
     */
    private $instances = [];
    /**
     * @var callable
     */
    private $delegate;

    /**
     * @param callable $delegate
     */
    public function __construct(callable $delegate)
    {
        $this->delegate = $delegate;
    }

    /**
     * @return mixed
     */
    public function __invoke()
    {
        $storeId = StoreContext::getInstance()->getStoreId();

        if (!array_key_exists($storeId, $this->instances)) {
            $this->instances[$storeId] = call_user_func($this->delegate);
        }

        return $this->instances[$storeId];
    }
}
