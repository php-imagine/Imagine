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

use Imagine\Driver\InfoProvider;
use Imagine\Image\Box;
use Imagine\Image\Palette\RGB;
use Imagine\Test\ImagineTestCase;

abstract class AbstractIsImageEqualTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @return \Imagine\Image\ImagineInterface
     */
    abstract protected function getImagine();

    public function testThrowsExceptionWithInvalidArguments()
    {
        $image = $this->getImagine()->create(new Box(1, 1));
        try {
            $this->assertImageEquals('invalid 1', $image);
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\Exception::class, $error, 'the first argument should be an ImageInterface instance');
        $this->assertRegularExpression('/^Argument #1 .* must be an? /', $error->getMessage());

        try {
            $this->assertImageEquals($image, 'invalid 2');
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\Exception::class, $error, 'the second argument should be an ImageInterface instance');
        $this->assertRegularExpression('/^Argument #1 .* must be an? /', $error->getMessage());

        try {
            $this->assertImageEquals($image, $image, '', 'invalid');
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\Exception::class, $error, 'the third argument should be a number');
        $this->assertRegularExpression('/^Argument #2 .* must be an? /', $error->getMessage());

        try {
            $this->assertImageEquals($image, $image, '', 0.1, null, 'invalid');
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\Exception::class, $error, 'the fourth argument should be an integer');
        $this->assertRegularExpression('/^Argument #4 .* must be an? /', $error->getMessage());

        try {
            $this->assertImageEquals($image, $image, '', 0.1, null, 0);
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\Exception::class, $error, 'the fourth argument should be a positive integer');
        $this->assertRegularExpression('/^Argument #4 .* must be an? /', $error->getMessage());

        try {
            $this->assertImageEquals('foo', 'bar', '', 0, $this->getImagine());
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\Imagine\Exception\InvalidArgumentException::class, $error, 'the fourth argument should be a positive integer');
        $this->assertRegularExpression('/^File .* does not exist.$/', $error->getMessage());
    }

    public static function sameImagesProvider()
    {
        return [
            ['#000', '#000'],
        ];
    }

    /**
     * @dataProvider sameImagesProvider
     *
     * @param string $color1
     * @param string $color2
     */
    public function testSameImages($color1, $color2)
    {
        $this->assertImageEquals($this->createImage($color1), $this->createImage($color2));
    }

    public static function differentImagesProvider()
    {
        return [
            ['#000', '#fff'],
        ];
    }

    /**
     * @dataProvider differentImagesProvider
     *
     * @param string $color1
     * @param string $color2
     */
    public function testDifferentImages($color1, $color2)
    {
        try {
            $this->assertImageEquals($this->createImage($color1), $this->createImage($color2));
            $error = null;
        } catch (\Exception $x) {
            $error = $x;
        }
        $this->assertInstanceOf(\PHPUnit\Framework\ExpectationFailedException::class, $error, 'different images should be detected as different');
    }

    /**
     * Data providers run before the tests of a missing driver are skipped, so they can not create the images.
     *
     * @param string $color
     *
     * @return \Imagine\Image\ImageInterface
     */
    private function createImage($color)
    {
        $palette = new RGB();

        return $this->getImagine()->create(new Box(3, 3), $palette->color($color));
    }
}
