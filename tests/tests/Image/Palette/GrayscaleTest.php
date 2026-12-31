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

use Imagine\Image\Palette\Color\Gray;
use Imagine\Image\Palette\Grayscale;

class GrayscaleTest extends AbstractPaletteTest
{
    public static function provideColorAndAlphaTuples()
    {
        $palette = static::getPalette();

        return [
            [new Gray($palette, [23], 100), [23, 23, 23], null],
            [new Gray($palette, [24], 3), [24, 24, 24], 3],
            [new Gray($palette, [23], 100), [23], null],
            [new Gray($palette, [24], 3), [24], 3],
            [new Gray($palette, [255], 100), [255], null],
            [new Gray($palette, [0], 100), [0], null],
        ];
    }

    public static function provideColorAndAlpha()
    {
        return [
            [[23, 23, 23], 50],
        ];
    }

    public static function provideColorsForBlending()
    {
        $palette = static::getPalette();

        return [
            [
                new Gray($palette, [55], 0),
                new Gray($palette, [1], 0),
                new Gray($palette, [50], 0),
                1.1,
            ],
            [
                new Gray($palette, [21], 0),
                new Gray($palette, [1], 0),
                new Gray($palette, [50], 0),
                0.4,
            ],
            [
                new Gray($palette, [204], 0),
                new Gray($palette, [255], 0),
                new Gray($palette, [0], 0),
                0.2,
            ],
        ];
    }

    protected static function getPalette()
    {
        return new Grayscale();
    }
}
