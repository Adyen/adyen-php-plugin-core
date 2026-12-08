<?php

namespace Adyen\Core\Tests\Infrastructure\Common;

/**
 * Class CallStack
 *
 * Inspects the call stack between a callback and the test method that triggered it.
 *
 * @package Adyen\Core\Tests\Infrastructure\Common
 */
class CallStack
{
    /**
     * Returns the frames without a file between the caller of this method and the given test method.
     *
     * A frame without a file is a callback invoked by an internal PHP function such as
     * call_user_func_array(). Error handlers of other modules may require a file in every frame,
     * e.g. PrestaShop EventBus 4.1.1 throws a TypeError on such a frame while it reports an error.
     *
     * @param string $testMethod Name of the test method that started the call.
     *
     * @return string[] Function names of the frames without a file.
     */
    public static function framesWithoutFileUntil(string $testMethod): array
    {
        $framesWithoutFile = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if ($frame['function'] === $testMethod) {
                break;
            }

            if (!isset($frame['file'])) {
                $framesWithoutFile[] = ($frame['class'] ?? '') . ($frame['type'] ?? '') . $frame['function'];
            }
        }

        return $framesWithoutFile;
    }
}
