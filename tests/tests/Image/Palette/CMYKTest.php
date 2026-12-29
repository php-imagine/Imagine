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
    public function provideColorAndAlphaTuples()
    {
        $palette = $this->getPalette();

        return array(
            array(new CMYKColor($palette, array(1, 2, 3, 4)), array(1, 2, 3, 4), null),
            array(new CMYKColor($palette, array(4, 3, 2, 1)), array(4, 3, 2, 1), null),
            array(new CMYKColor($palette, array(0, 33, 67, 99)), array(3, 2, 1), null),
            array(new CMYKColor($palette, array(0, 0, 0, 0)), array(255, 255, 255), null),
            array(new CMYKColor($palette, array(0, 0, 0, 100)), array(0, 0, 0), null),
        );
    }

    public function provideColorAndAlpha()
    {
        return array(
            array(array(4, 3, 2, 1), null),
        );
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

    public function provideColorsForBlending()
    {
        $palette = $this->getPalette();

        return array(
            array(
                new CMYKColor($palette, array(55, 27, 35, 44)),
                new CMYKColor($palette, array(1, 2, 3, 4)),
                new CMYKColor($palette, array(50, 25, 32, 40)),
                1.1,
            ),
            array(
                new CMYKColor($palette, array(21, 11, 15, 18)),
                new CMYKColor($palette, array(1, 2, 3, 4)),
                new CMYKColor($palette, array(50, 25, 32, 40)),
                0.4,
            ),
            array(
                new CMYKColor($palette, array(50, 50, 0, 20)),
                new CMYKColor($palette, array(100, 0, 0, 20)),
                new CMYKColor($palette, array(0, 100, 0, 20)),
                0.5,
            ),
        );
    }

    protected function getPalette()
    {
        return new CMYK();
    }
}
