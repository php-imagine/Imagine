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
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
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
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $parser = new ColorParser();
        $parser->parseToCMYK($value);
    }

    public function provideRGBdataToParse()
    {
        return array(
            array(array(255, 255, 0), 'ff0'),
            array(array(255, 255, 0), '#ff0'),
            array(array(205, 162, 52), 'CDA234'),
            array(array(205, 162, 52), '#CDA234'),
            array(array(205, 162, 52), 13476404),
            array(array(124, 32, 125), array(124, 32, 125)),
            array(array(138, 122, 107), array(10, 20, 30, 40)),
            array(array(138, 122, 107), 'cmyk(10, 20, 30, 40)'),
        );
    }

    public function provideCMYKdataToParse()
    {
        return array(
            array(array(0, 0, 0, 0), 'FFFFFF'),
            array(array(0, 0, 0, 100), '000000'),
            array(array(0, 21, 75, 20), 'CDA234'),
            array(array(0, 21, 75, 20), '#CDA234'),
            array(array(0, 21, 75, 20), 'cmyk(0, 21, 75, 20)'),
            array(array(0, 21, 75, 20), 'cmyk(0,21,75,20)'),
            array(array(0, 21, 75, 20), 'cmyk(0%, 21%, 75%, 20%)'),
            array(array(0, 21, 75, 20), 'cmyk(0%,21%,75%,20%)'),
            array(array(0, 21, 75, 20), 13476404),
            array(array(100, 0, 100, 0), '#00FF00'),
            array(array(24, 32, 75, 12), array(24, 32, 75, 12)),
        );
    }

    public function provideRGBdataThatFail()
    {
        $result = array(
            array(array(0, 1)),
            array(array(0, 1, 0, 1, 0)),
            array('1234'),
            array('#1234'),
            array('##fff'),
            array('#gg0000'),
            array('xyz'),
            array('12345z'),
            array('ff 000'),
            array('-1-1-1'),
            array("ff00\n0"),
            array('cmyk(a, b, c, d)'),
            array('cmyk(10x, 20, 30, 40)'),
            array('cmyk(, 20, 30, 40)'),
        );
        if (function_exists('imagecreatetruecolor')) {
            $result[] = array(imagecreatetruecolor(10, 10));
        }

        return $result;
    }

    public function provideCMYKdataThatFail()
    {
        $result = array(
            array(array(0, 1)),
            array(array(0, 1, 0, 1, 0)),
            array('1234'),
            array('#1234'),
            array('cmyk(a, b, c, d)'),
            array('cmyk(10x, 20, 30, 40)'),
            array('cmyk(, 20, 30, 40)'),
        );
        if (function_exists('imagecreatetruecolor')) {
            $result[] = array(imagecreatetruecolor(10, 10));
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
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $parser = new ColorParser();
        $parser->parseToGrayscale($value);
    }

    public function provideGrayscaledataToParse()
    {
        return array(
            array(array(23), array(23, 23, 23)),
            array(array(0), array(0, 0, 0)),
            array(array(255), array(255, 255, 255)),
            array(array(23), array(23)),
            array(array(0), array(0)),
            array(array(255), array(255)),
            array(array(136), '#888888'),
            array(array(153), '999999'),
            array(array(0), '#000000'),
            array(array(255), 'FFFFFF'),
        );
    }

    public function provideGrayscaledataThatFail()
    {
        return array(
            array(array(23, 23, 24)),
            array(array(0, 0, 1)),
            array('#656666'),
            array('777677'),
        );
    }
}
