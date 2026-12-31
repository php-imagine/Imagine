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

use ErrorException;
use Imagine\Exception\RuntimeException;

class ErrorHandling
{
    /**
     * Call a callback ignoring $flags warnings.
     *
     * @template T
     *
     * @param int $flags The flags to be ignored (eg E_WARNING | E_NOTICE)
     * @param callable(): T $callback The callable to be called
     *
     * @throws \Exception Throws an Exception if $callback throws an Exception
     * @throws \Throwable Throws an Throwable if $callback throws an Throwable
     *
     * @return T Returns the result of $callback
     */
    public static function ignoring($flags, $callback)
    {
        set_error_handler(
            static function () {
                return true;
            },
            $flags
        );
        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Call a callback and throws a RuntimeException if a $flags warning is thrown.
     *
     * @template T
     *
     * @param int $flags The flags to be intercepted (eg E_WARNING | E_NOTICE)
     * @param callable(): T $callback The callable to be called
     *
     * @throws RuntimeException
     * @throws \Imagine\Exception\RuntimeException
     * @throws \Exception
     * @throws \Throwable
     *
     * @return T Returns the result of $callback
     */
    public static function throwingRuntimeException($flags, $callback)
    {
        set_error_handler(
            static function ($errno, $errstr, $errfile, $errline) {
                if (error_reporting() !== 0) {
                    throw new RuntimeException($errstr, $errno, new ErrorException($errstr, 0, $errno, $errfile, $errline));
                }

                return true;
            },
            $flags
        );
        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}
