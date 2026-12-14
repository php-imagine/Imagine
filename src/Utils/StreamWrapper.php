<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Utils;

class StreamWrapper
{
    /**
     * Opening a path with these wrappers may run code: they are not used even if they are registered.
     *
     * @var string[]
     */
    private static $unsafeWrappers = array('expect', 'phar');

    /**
     * Get the scheme of a path that can be accessed with a registered PHP stream wrapper.
     *
     * @param string $path
     *
     * @return string the lower-case scheme, or an empty string if $path can't be accessed with a PHP stream wrapper
     */
    public static function getScheme($path)
    {
        $matches = null;
        // At least two characters: a single one is a Windows drive letter
        if (!preg_match('/^([a-z][a-z0-9+.\-]+):\/\//i', (string) $path, $matches)) {
            return '';
        }
        $scheme = strtolower($matches[1]);
        if (in_array($scheme, self::$unsafeWrappers, true)) {
            return '';
        }

        return in_array($scheme, array_map('strtolower', stream_get_wrappers()), true) ? $scheme : '';
    }
}
