<?php

namespace Adyen\Core\BusinessLogic\AdminAPI\Connection;

/**
 * Class ApiKeyMask
 *
 * The admin UI shows the stored API key only in masked form and sends the masked value back unchanged when the
 * merchant saves other connection fields. The masked value maps back to the stored key on the server.
 *
 * @package Adyen\Core\BusinessLogic\AdminAPI\Connection
 */
class ApiKeyMask
{
    private const MASK = '********';
    private const VISIBLE_SUFFIX_LENGTH = 4;

    /**
     * @param string $apiKey
     *
     * @return string Empty for an empty key, otherwise the mask followed by the last characters of the key.
     */
    public static function mask(string $apiKey): string
    {
        if ($apiKey === '') {
            return '';
        }

        if (strlen($apiKey) <= 2 * self::VISIBLE_SUFFIX_LENGTH) {
            return self::MASK;
        }

        return self::MASK . substr($apiKey, -self::VISIBLE_SUFFIX_LENGTH);
    }

    /**
     * @param string|null $submittedApiKey Value from the admin form.
     * @param string|null $storedApiKey Key stored for the same mode, if any.
     *
     * @return string|null The stored key when the form sent its mask back, otherwise the submitted key.
     */
    public static function resolve(?string $submittedApiKey, ?string $storedApiKey): ?string
    {
        if ($submittedApiKey !== null && $storedApiKey && hash_equals(self::mask($storedApiKey), trim($submittedApiKey))) {
            return $storedApiKey;
        }

        return $submittedApiKey;
    }
}
