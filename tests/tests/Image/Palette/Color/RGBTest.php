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
use Imagine\Image\Palette\Color\RGB;
use Imagine\Image\Palette\RGB as RGBPalette;

class RGBTest extends AbstractColorTest
{
    public static function provideOpaqueColors()
    {
        return [
            [new RGB(new RGBPalette(), [12, 123, 245], 100)],
            [new RGB(new RGBPalette(), [0, 0, 0], 100)],
            [new RGB(new RGBPalette(), [255, 255, 255], 100)],
        ];
    }

    public static function provideNotOpaqueColors()
    {
        return [
            [static::getColor()],
            [new RGB(new RGBPalette(), [12, 123, 245], 23)],
            [new RGB(new RGBPalette(), [0, 0, 0], 45)],
            [new RGB(new RGBPalette(), [255, 255, 255], 0)],
        ];
    }

    public static function provideGrayscaleData()
    {
        return [
            ['#686868', static::getColor()],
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
        return new RGB(new RGBPalette(), [12, 123, 245], 14);
    }

    public static function provideColorAndValueComponents()
    {
        return [
            [[
                ColorInterface::COLOR_RED => 12,
                ColorInterface::COLOR_GREEN => 123,
                ColorInterface::COLOR_BLUE => 245,
            ], static::getColor()],
        ];
    }
}
