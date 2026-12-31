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

use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Color\CMYK as CMYKColor;

class CMYKTest extends AbstractPaletteTest
{
    public static function provideColorAndAlphaTuples()
    {
        $palette = static::getPalette();

        return [
            [new CMYKColor($palette, [1, 2, 3, 4]), [1, 2, 3, 4], null],
            [new CMYKColor($palette, [4, 3, 2, 1]), [4, 3, 2, 1], null],
            [new CMYKColor($palette, [0, 33, 67, 99]), [3, 2, 1], null],
            [new CMYKColor($palette, [0, 0, 0, 0]), [255, 255, 255], null],
            [new CMYKColor($palette, [0, 0, 0, 100]), [0, 0, 0], null],
        ];
    }

    public static function provideColorAndAlpha()
    {
        return [
            [[4, 3, 2, 1], null],
        ];
    }

    /**
     * @group always-skipped
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\Palette\AbstractPaletteTest::testColorWithDifferentAlphasAreNotSame()
     */
    public function testColorWithDifferentAlphasAreNotSame($color = null, $alpha = null)
    {
        $this->markTestSkipped('CMYK color does not support alpha');
    }

    public static function provideColorsForBlending()
    {
        $palette = static::getPalette();

        return [
            [
                new CMYKColor($palette, [55, 27, 35, 44]),
                new CMYKColor($palette, [1, 2, 3, 4]),
                new CMYKColor($palette, [50, 25, 32, 40]),
                1.1,
            ],
            [
                new CMYKColor($palette, [21, 11, 15, 18]),
                new CMYKColor($palette, [1, 2, 3, 4]),
                new CMYKColor($palette, [50, 25, 32, 40]),
                0.4,
            ],
            [
                new CMYKColor($palette, [50, 50, 0, 20]),
                new CMYKColor($palette, [100, 0, 0, 20]),
                new CMYKColor($palette, [0, 100, 0, 20]),
                0.5,
            ],
        ];
    }

    protected static function getPalette()
    {
        return new CMYK();
    }
}
