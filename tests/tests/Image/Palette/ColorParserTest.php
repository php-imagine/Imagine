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

use Imagine\Image\Palette\ColorParser;
use Imagine\Test\ImagineTestCase;

class ColorParserTest extends ImagineTestCase
{
    /**
     * @dataProvider provideRGBdataToParse
     *
     * @param mixed $expected
     * @param mixed $value
     */
    public function testParseToRGB($expected, $value)
    {
        $parser = new ColorParser();

        $this->assertSame($expected, $parser->parseToRGB($value));
    }

    /**
     * @dataProvider provideRGBdataThatFail
     *
     * @param mixed $value
     */
    public function testParseToRGBThatFails($value)
    {
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $parser = new ColorParser();
        $parser->parseToRGB($value);
    }

    /**
     * @dataProvider provideCMYKdataToParse
     *
     * @param mixed $expected
     * @param mixed $value
     */
    public function testParseToCMYK($expected, $value)
    {
        $parser = new ColorParser();

        $this->assertSame($expected, $parser->parseToCMYK($value));
    }

    /**
     * @dataProvider provideCMYKdataThatFail
     *
     * @param mixed $value
     */
    public function testParseToCMYKThatFails($value)
    {
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $parser = new ColorParser();
        $parser->parseToCMYK($value);
    }

    public static function provideRGBdataToParse()
    {
        return [
            [[255, 255, 0], 'ff0'],
            [[255, 255, 0], '#ff0'],
            [[205, 162, 52], 'CDA234'],
            [[205, 162, 52], '#CDA234'],
            [[205, 162, 52], 13476404],
            [[124, 32, 125], [124, 32, 125]],
            [[138, 122, 107], [10, 20, 30, 40]],
            [[138, 122, 107], 'cmyk(10, 20, 30, 40)'],
        ];
    }

    public static function provideCMYKdataToParse()
    {
        return [
            [[0, 0, 0, 0], 'FFFFFF'],
            [[0, 0, 0, 100], '000000'],
            [[0, 21, 75, 20], 'CDA234'],
            [[0, 21, 75, 20], '#CDA234'],
            [[0, 21, 75, 20], 'cmyk(0, 21, 75, 20)'],
            [[0, 21, 75, 20], 'cmyk(0,21,75,20)'],
            [[0, 21, 75, 20], 'cmyk(0%, 21%, 75%, 20%)'],
            [[0, 21, 75, 20], 'cmyk(0%,21%,75%,20%)'],
            [[0, 21, 75, 20], 13476404],
            [[100, 0, 100, 0], '#00FF00'],
            [[24, 32, 75, 12], [24, 32, 75, 12]],
        ];
    }

    public static function provideRGBdataThatFail()
    {
        $result = [
            [[0, 1]],
            [[0, 1, 0, 1, 0]],
            ['1234'],
            ['#1234'],
            ['##fff'],
            ['#gg0000'],
            ['xyz'],
            ['12345z'],
            ['ff 000'],
            ['-1-1-1'],
            ["ff00\n0"],
            ['cmyk(a, b, c, d)'],
            ['cmyk(10x, 20, 30, 40)'],
            ['cmyk(, 20, 30, 40)'],
        ];
        if (function_exists('imagecreatetruecolor')) {
            $result[] = [imagecreatetruecolor(10, 10)];
        }

        return $result;
    }

    public static function provideCMYKdataThatFail()
    {
        $result = [
            [[0, 1]],
            [[0, 1, 0, 1, 0]],
            ['1234'],
            ['#1234'],
            ['cmyk(a, b, c, d)'],
            ['cmyk(10x, 20, 30, 40)'],
            ['cmyk(, 20, 30, 40)'],
        ];
        if (function_exists('imagecreatetruecolor')) {
            $result[] = [imagecreatetruecolor(10, 10)];
        }

        return $result;
    }

    /**
     * @dataProvider provideGrayscaledataToParse
     *
     * @param mixed $expected
     * @param mixed $value
     */
    public function testParseToGrayscale($expected, $value)
    {
        $parser = new ColorParser();

        $this->assertEquals($expected, $parser->parseToGrayscale($value));
    }

    /**
     * @dataProvider provideGrayscaledataThatFail
     *
     * @param mixed $value
     */
    public function testParseToGrayscaleThatFails($value)
    {
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $parser = new ColorParser();
        $parser->parseToGrayscale($value);
    }

    public static function provideGrayscaledataToParse()
    {
        return [
            [[23], [23, 23, 23]],
            [[0], [0, 0, 0]],
            [[255], [255, 255, 255]],
            [[23], [23]],
            [[0], [0]],
            [[255], [255]],
            [[136], '#888888'],
            [[153], '999999'],
            [[0], '#000000'],
            [[255], 'FFFFFF'],
        ];
    }

    public static function provideGrayscaledataThatFail()
    {
        return [
            [[23, 23, 24]],
            [[0, 0, 1]],
            ['#656666'],
            ['777677'],
        ];
    }
}
