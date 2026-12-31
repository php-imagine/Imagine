<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Constraint;

use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Palette\Grayscale;
use Imagine\Image\Palette\RGB;
use Imagine\Test\ImagineTestCase;

class IsColorSimilarTest extends ImagineTestCase
{
    public static function isColorSimilarShouldFailProvider()
    {
        $rgb = new RGB();
        $grayscale = new Grayscale();
        $cmyk = new CMYK();

        return [
            [$rgb->color('#000000'), $rgb->color('#ffffff'), 0],
            [$grayscale->color('#000000'), $grayscale->color('#ffffff'), 0],
            [$cmyk->color('#000000'), $cmyk->color('#ffffff'), 0],
            [$rgb->color('#000000'), $rgb->color('#000001'), sqrt(1) - 0.00001],
            [$rgb->color('#000000'), $rgb->color('#000101'), sqrt(2) - 0.00001],
            [$rgb->color('#000000'), $rgb->color('#010101'), sqrt(3) - 0.00001],
            [$grayscale->color('#000000'), $grayscale->color('#010101'), 1 - 0.00001],
            [$rgb->color('#000000', 50), $rgb->color('#000000', 51), 2.55 - 0.00001],
        ];
    }

    /**
     * @dataProvider isColorSimilarShouldFailProvider
     *
     * @param float $maxDistance
     */
    public function testIsColorSimilarShouldFail(ColorInterface $color1, ColorInterface $color2, $maxDistance)
    {
        $this->isGoingToThrowException(\PHPUnit\Framework\ExpectationFailedException::class);
        $this->assertColorSimilar($color1, $color2, '', $maxDistance);
    }

    public static function isColorSimilarShouldSucceedProvider()
    {
        $rgb = new RGB();
        $grayscale = new Grayscale();
        $cmyk = new CMYK();

        return [
            [$rgb->color('#000000'), $rgb->color('#000000'), 0],
            [$grayscale->color('#ffffff'), $grayscale->color('#ffffff'), 0],
            [$cmyk->color('#777777'), $cmyk->color('#777777'), 0],
            [$rgb->color('#000000'), $rgb->color('#000001'), sqrt(1) + 0.00001],
            [$rgb->color('#000000'), $rgb->color('#000101'), sqrt(2) + 0.00001],
            [$rgb->color('#000000'), $rgb->color('#010101'), sqrt(3) + 0.00001],
            [$grayscale->color('#000000'), $grayscale->color('#010101'), 1 + 0.00001],
            [$rgb->color('#000000', 50), $rgb->color('#000000', 51), 2.55 + 0.00001],
        ];
    }

    /**
     * @dataProvider isColorSimilarShouldSucceedProvider
     *
     * @param float $maxDistance
     */
    public function testIsColorSimilarShouldSucceed(ColorInterface $color1, ColorInterface $color2, $maxDistance)
    {
        $this->assertColorSimilar($color1, $color2, '', $maxDistance);
    }
}
