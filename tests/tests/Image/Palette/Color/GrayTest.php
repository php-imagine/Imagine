<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image\Palette\Color;

use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Palette\Color\Gray;
use Imagine\Image\Palette\Grayscale;

class GrayTest extends AbstractColorTest
{
    public static function provideOpaqueColors()
    {
        return [
            [new Gray(new Grayscale(), [12], 100)],
            [new Gray(new Grayscale(), [0], 100)],
            [new Gray(new Grayscale(), [255], 100)],
        ];
    }

    public static function provideNotOpaqueColors()
    {
        return [
            [static::getColor()],
            [new Gray(new Grayscale(), [12], 23)],
            [new Gray(new Grayscale(), [0], 45)],
            [new Gray(new Grayscale(), [255], 0)],
        ];
    }

    public static function provideGrayscaleData()
    {
        return [
            ['#0c0c0c', static::getColor()],
        ];
    }

    public static function provideColorAndAlphaTuples()
    {
        return [
            [14, static::getColor()],
        ];
    }

    protected static function getColor()
    {
        return new Gray(new Grayscale(), [12], 14);
    }

    public static function provideColorAndValueComponents()
    {
        return [
            [[
                ColorInterface::COLOR_GRAY => 12,
            ], static::getColor()],
        ];
    }
}
