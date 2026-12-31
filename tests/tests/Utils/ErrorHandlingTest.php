<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Utils;

use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\RuntimeException;
use Imagine\Test\ImagineTestCase;
use Imagine\Utils\ErrorHandling;

class ErrorHandlingTest extends ImagineTestCase
{
    public function testIgnoringShouldReturnTheResultOfTheCallback()
    {
        $errorHandler = $this->getCurrentErrorHandler();
        $result = ErrorHandling::ignoring(E_USER_WARNING, static function () {
            trigger_error('Ignored warning', E_USER_WARNING);

            return 'result';
        });
        $this->assertSame('result', $result);
        $this->assertSame($errorHandler, $this->getCurrentErrorHandler());
    }

    public function testIgnoringShouldRethrowTheExceptionsOfTheCallback()
    {
        $errorHandler = $this->getCurrentErrorHandler();
        $exception = new InvalidArgumentException('Sample exception');
        try {
            ErrorHandling::ignoring(E_USER_WARNING, static function () use ($exception) {
                throw $exception;
            });
            $thrown = null;
        } catch (InvalidArgumentException $x) {
            $thrown = $x;
        }
        $this->assertSame($exception, $thrown);
        $this->assertSame($errorHandler, $this->getCurrentErrorHandler());
    }

    public function testThrowingRuntimeExceptionShouldReturnTheResultOfTheCallback()
    {
        $errorHandler = $this->getCurrentErrorHandler();
        $result = ErrorHandling::throwingRuntimeException(E_USER_WARNING, static function () {
            return 'result';
        });
        $this->assertSame('result', $result);
        $this->assertSame($errorHandler, $this->getCurrentErrorHandler());
    }

    public function testThrowingRuntimeExceptionShouldConvertTheErrors()
    {
        $errorHandler = $this->getCurrentErrorHandler();
        try {
            ErrorHandling::throwingRuntimeException(E_USER_WARNING, static function () {
                trigger_error('Sample warning', E_USER_WARNING);
            });
            $thrown = null;
        } catch (RuntimeException $x) {
            $thrown = $x;
        }
        $this->assertInstanceOf('Imagine\Exception\RuntimeException', $thrown);
        $this->assertSame('Sample warning', $thrown->getMessage());
        $this->assertSame($errorHandler, $this->getCurrentErrorHandler());
    }

    /**
     * @return callable|null
     */
    private function getCurrentErrorHandler()
    {
        $errorHandler = set_error_handler(static function () {
        });
        restore_error_handler();

        return $errorHandler;
    }
}
