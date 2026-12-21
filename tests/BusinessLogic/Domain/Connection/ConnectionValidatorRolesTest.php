<?php

namespace Adyen\Core\Tests\BusinessLogic\Domain\Connection;

use Adyen\Core\BusinessLogic\Domain\Connection\Repositories\ConnectionSettingsRepository;
use Adyen\Core\BusinessLogic\Domain\Connection\Services\ConnectionValidator;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The validator demands only the API key roles that the core API calls use, so a merchant can create a key without
 * account write, store, payout or data protection access.
 */
class ConnectionValidatorRolesTest extends TestCase
{
    private const MINIMUM_ROLES = [
        'Management API - Accounts read',
        'Management API - Webhooks read',
        'Management API - Webhooks read and write',
        'Management API - API credentials read and write',
        'Management API — Payment methods read',
        'Checkout encrypted cardholder data',
        'Checkout webservice role',
        'Merchant Recurring role',
        'Merchant PAL Webservice role',
    ];

    public function testKeyWithTheMinimumRolesIsAccepted(): void
    {
        static::assertTrue($this->validateUserRoles(self::MINIMUM_ROLES));
    }

    public function testKeyWithAdditionalRolesIsAccepted(): void
    {
        $roles = array_merge(self::MINIMUM_ROLES, [
            'Management API - Accounts read and write',
            'Management API - Stores read and write',
            'Data Protection API',
        ]);

        static::assertTrue($this->validateUserRoles($roles));
    }

    /**
     * @dataProvider requiredRoles
     *
     * @param string $missingRole
     */
    public function testKeyWithoutARequiredRoleIsRejected(string $missingRole): void
    {
        static::assertFalse($this->validateUserRoles(array_values(array_diff(self::MINIMUM_ROLES, [$missingRole]))));
    }

    /**
     * @return array
     */
    public function requiredRoles(): array
    {
        return array_map(static function (string $role) {
            return [$role];
        }, self::MINIMUM_ROLES);
    }

    private function validateUserRoles(array $roles): bool
    {
        $validator = new ConnectionValidator($this->createMock(ConnectionSettingsRepository::class));
        $method = new ReflectionMethod($validator, 'validateUserRoles');
        $method->setAccessible(true);

        return $method->invoke($validator, $roles);
    }
}
