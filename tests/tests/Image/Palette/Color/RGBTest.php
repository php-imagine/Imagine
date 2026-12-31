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
    public function provideOpaqueColors()
    {
        return [
            [new RGB(new RGBPalette(), [12, 123, 245], 100)],
            [new RGB(new RGBPalette(), [0, 0, 0], 100)],
            [new RGB(new RGBPalette(), [255, 255, 255], 100)],
        ];
    }

    public function provideNotOpaqueColors()
    {
        return [
            [$this->getColor()],
            [new RGB(new RGBPalette(), [12, 123, 245], 23)],
            [new RGB(new RGBPalette(), [0, 0, 0], 45)],
            [new RGB(new RGBPalette(), [255, 255, 255], 0)],
        ];
    }

    public function provideGrayscaleData()
    {
        return [
            ['#686868', $this->getColor()],
        ];
    }

    public function provideColorAndAlphaTuples()
    {
        return [
            [14, $this->getColor()],
        ];
    }

    protected function getColor()
    {
        return new RGB(new RGBPalette(), [12, 123, 245], 14);
    }

    public function provideColorAndValueComponents()
    {
        return [
            [[
                ColorInterface::COLOR_RED => 12,
                ColorInterface::COLOR_GREEN => 123,
                ColorInterface::COLOR_BLUE => 245,
            ], $this->getColor()],
        ];
    }
}
