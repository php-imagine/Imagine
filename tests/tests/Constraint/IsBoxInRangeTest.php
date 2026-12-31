<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Constraint;

use Imagine\Image\Box;
use Imagine\Image\BoxInterface;
use Imagine\Test\ImagineTestCase;

class IsBoxInRangeTest extends ImagineTestCase
{
    public static function isBoxInRangeShouldFailProvider()
    {
        return [
            [10, 20, 30, 40, new Box(1, 1)],
            [10, 20, 30, 40, new Box(9, 41)],
            [1, 1, 2, 2, new Box(1, 3)],
        ];
    }

    /**
     * @dataProvider isBoxInRangeShouldFailProvider
     *
     * @param int $minWidth
     * @param int $maxWidth
     * @param int $minHeight
     * @param int $maxHeight
     */
    public function testIsBoxInRangeShouldFail($minWidth, $maxWidth, $minHeight, $maxHeight, BoxInterface $actual)
    {
        $this->isGoingToThrowException(\PHPUnit\Framework\ExpectationFailedException::class);
        $this->assertBoxInRange($minWidth, $maxWidth, $minHeight, $maxHeight, $actual);
    }

    public static function isBoxInRangeShouldSucceedProvider()
    {
        return [
            [10, 20, 30, 40, new Box(10, 30)],
            [10, 20, 30, 40, new Box(10, 40)],
            [10, 20, 30, 40, new Box(15, 40)],
            [1, 1, 2, 2, new Box(1, 2)],
        ];
    }

    /**
     * @dataProvider isBoxInRangeShouldSucceedProvider

     *
     * @param int $minWidth
     * @param int $maxWidth
     * @param int $minHeight
     * @param int $maxHeight
     */
    public function testIsBoxInRangeShouldSucceed($minWidth, $maxWidth, $minHeight, $maxHeight, BoxInterface $actual)
    {
        $this->assertBoxInRange($minWidth, $maxWidth, $minHeight, $maxHeight, $actual);
    }
}
