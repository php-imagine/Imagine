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

use Imagine\Test\ImagineTestCase;

abstract class AbstractColorTest extends ImagineTestCase
{
    /**
     * @dataProvider provideColorAndAlphaTuples
     *
     * @param mixed $expected
     * @param mixed $color
     */
    public function testGetAlpha($expected, $color)
    {
        $this->assertEquals($expected, $color->getAlpha());
    }

    public function testGetPalette()
    {
        $this->assertInstanceOf(\Imagine\Image\Palette\PaletteInterface::class, static::getColor()->getPalette());
    }

    /**
     * @dataProvider provideColorAndValueComponents
     *
     * @param mixed $expected
     * @param mixed $color
     */
    public function testGetvalue($expected, $color)
    {
        $data = [];

        foreach ($color->getPalette()->pixelDefinition() as $component) {
            $data[$component] = $color->getValue($component);
        }

        $this->assertEquals($expected, $data);
    }

    public function testDissolve()
    {
        $color = static::getColor();
        $alpha = $color->getAlpha();
        $signature = (string) $color;

        $color2 = $color->dissolve(2);
        $this->assertEquals(2 + $alpha, $color2->getAlpha());
        $this->assertEquals($signature, (string) $color2);

        $color2 = $color->dissolve(200);
        $this->assertEquals(100, $color2->getAlpha());
        $this->assertEquals($signature, (string) $color2);

        $color2 = $color->dissolve(-200);
        $this->assertEquals(0, $color2->getAlpha());
        $this->assertEquals($signature, (string) $color2);
    }

    public function testLighten()
    {
        $color = static::getColor();

        $data = [];

        foreach ($color->getPalette()->pixelDefinition() as $component) {
            $data[$component] = $color->getValue($component);
        }

        $color->lighten(4);

        foreach ($color->getPalette()->pixelDefinition() as $component) {
            $this->assertLessThanOrEqual($data[$component], $color->getValue($component));
        }
    }

    public function testDarken()
    {
        $color = static::getColor();

        $data = [];

        foreach ($color->getPalette()->pixelDefinition() as $component) {
            $data[$component] = $color->getValue($component);
        }

        $color->darken(4);

        foreach ($color->getPalette()->pixelDefinition() as $component) {
            $this->assertGreaterThanOrEqual($data[$component], $color->getValue($component));
        }
    }

    /**
     * @dataProvider provideGrayscaleData
     *
     * @param mixed $expected
     * @param mixed $color
     */
    public function testGrayscale($expected, $color)
    {
        $this->assertEquals($expected, (string) $color->grayscale());
    }

    /**
     * @dataProvider provideOpaqueColors
     *
     * @param mixed $color
     */
    public function testIsOpaque($color)
    {
        $this->assertTrue($color->isOpaque());
    }

    /**
     * @dataProvider provideNotOpaqueColors
     *
     * @param mixed $color
     */
    public function testIsNotOpaque($color)
    {
        $this->assertFalse($color->isOpaque());
    }

    abstract public static function provideColorAndValueComponents();

    abstract public static function provideOpaqueColors();

    abstract public static function provideNotOpaqueColors();

    abstract public static function provideGrayscaleData();

    abstract public static function provideColorAndAlphaTuples();

    /**
     * @return \Imagine\Image\Palette\Color\ColorInterface
     */
    abstract protected static function getColor();
}
