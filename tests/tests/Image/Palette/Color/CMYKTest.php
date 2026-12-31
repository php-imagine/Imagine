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

use Imagine\Image\Palette\CMYK as CMYKPalette;
use Imagine\Image\Palette\Color\CMYK;
use Imagine\Image\Palette\Color\ColorInterface;

class CMYKTest extends AbstractColorTest
{
    public function testDissolve()
    {
        $this->isGoingToThrowException(\Imagine\Exception\RuntimeException::class);
        static::getColor()->dissolve(1);
    }

    public static function provideOpaqueColors()
    {
        return [
            [static::getColor()],
        ];
    }

    /**
     * @group always-skipped
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\Palette\Color\AbstractColorTest::testIsNotOpaque()
     */
    public function testIsNotOpaque($color = null)
    {
        $this->markTestSkipped('CMYK color does not support alpha');
    }

    /**
     * @group always-skipped
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\Palette\Color\AbstractColorTest::provideNotOpaqueColors()
     */
    public static function provideNotOpaqueColors()
    {
        self::markTestSkipped('CMYK color does not support alpha');
    }

    public static function provideGrayscaleData()
    {
        return [
            ['cmyk(42%, 42%, 42%, 25%)', static::getColor()],
        ];
    }

    public static function provideColorAndAlphaTuples()
    {
        return [
            [null, static::getColor()],
        ];
    }

    protected static function getColor()
    {
        return new CMYK(new CMYKPalette(), [12, 23, 45, 25]);
    }

    public static function provideColorAndValueComponents()
    {
        return [
            [[
                ColorInterface::COLOR_CYAN => 12,
                ColorInterface::COLOR_MAGENTA => 23,
                ColorInterface::COLOR_YELLOW => 45,
                ColorInterface::COLOR_KEYLINE => 25,
            ], static::getColor()],
        ];
    }
}
