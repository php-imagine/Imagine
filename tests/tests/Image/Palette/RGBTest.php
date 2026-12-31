<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image\Palette;

use Imagine\Image\Palette\Color\RGB as RGBColor;
use Imagine\Image\Palette\RGB;

class RGBTest extends AbstractPaletteTest
{
    public static function provideColorAndAlphaTuples()
    {
        $palette = static::getPalette();

        return [
            [new RGBColor($palette, [23, 24, 0], 0), [23, 24, 0], null],
            [new RGBColor($palette, [23, 24, 0], 0), [23, 24, 0], 0],
            [new RGBColor($palette, [23, 24, 0], 3), [23, 24, 0], 3],
            [new RGBColor($palette, [130, 128, 168], 3), [23, 24, 0, 34], 3],
            [new RGBColor($palette, [255, 255, 255], 0), [0, 0, 0, 0], null],
            [new RGBColor($palette, [0, 0, 0], 0), [0, 0, 0, 100], null],
        ];
    }

    public static function provideColorAndAlpha()
    {
        return [
            [[23, 24, 0], 50],
        ];
    }

    public static function provideColorsForBlending()
    {
        $palette = static::getPalette();

        return [
            [
                new RGBColor($palette, [118, 0, 0], 0),
                new RGBColor($palette, [230, 0, 0], 0),
                new RGBColor($palette, [128, 0, 0], 0),
                1.1,
            ],
            [
                new RGBColor($palette, [21, 11, 15], 0),
                new RGBColor($palette, [1, 2, 3], 0),
                new RGBColor($palette, [50, 25, 32], 0),
                0.4,
            ],
            [
                new RGBColor($palette, [20, 30, 40], 0),
                new RGBColor($palette, [20, 30, 40], 0),
                new RGBColor($palette, [200, 210, 220], 0),
                0.0,
            ],
            [
                new RGBColor($palette, [(20 + 200) / 2, (30 + 210) / 2, (40 + 220) / 2], 0),
                new RGBColor($palette, [20, 30, 40], 0),
                new RGBColor($palette, [200, 210, 220], 0),
                0.5,
            ],
            [
                new RGBColor($palette, [200, 210, 220], 0),
                new RGBColor($palette, [20, 30, 40], 0),
                new RGBColor($palette, [200, 210, 220], 0),
                1.0,
            ],
        ];
    }

    protected static function getPalette()
    {
        return new RGB();
    }
}
