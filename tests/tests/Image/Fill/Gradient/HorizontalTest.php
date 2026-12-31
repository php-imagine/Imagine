<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image\Fill\Gradient;

use Imagine\Image\Fill\Gradient\Horizontal;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Point;

class HorizontalTest extends LinearTest
{
    /**
     * (non-PHPdoc).
     *
     * @see LinearTest::getEnd()
     */
    protected function getEnd()
    {
        return static::getColor('fff');
    }

    /**
     * (non-PHPdoc).
     *
     * @see LinearTest::getStart()
     */
    protected function getStart()
    {
        return static::getColor('000');
    }

    /**
     * (non-PHPdoc).
     *
     * @see LinearTest::getMask()
     */
    protected function getFill(ColorInterface $start, ColorInterface $end)
    {
        return new Horizontal(100, $start, $end);
    }

    /**
     * (non-PHPdoc).
     *
     * @see LinearTest::getPointsAndShades()
     */
    public static function getPointsAndColors()
    {
        return [
            [static::getColor('fff'), new Point(100, 5)],
            [static::getColor('000'), new Point(0, 15)],
            [static::getColor([128, 128, 128]), new Point(50, 25)],
        ];
    }
}
