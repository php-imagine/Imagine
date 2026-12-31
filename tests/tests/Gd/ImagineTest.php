<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Gd;

use Imagine\Gd\DriverInfo;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Imagine\Image\Palette\RGB;
use Imagine\Test\Image\AbstractImagineTest;

/**
 * @group gd
 */
class ImagineTest extends AbstractImagineTest
{
    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\InfoProvider::getDriverInfo()
     */
    public static function getDriverInfo($required = true)
    {
        return DriverInfo::get($required);
    }

    public function testShouldNotCreateImagesWithColorsThatAreNotRGB()
    {
        $color = $this->getMockBuilder(\Imagine\Image\Palette\Color\ColorInterface::class)->getMock();
        $color
            ->expects($this->any())
            ->method('getPalette')
            ->will($this->returnValue(new RGB()))
        ;
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class, 'GD driver only supports RGB colors');
        $this->getImagine()->create(new Box(10, 10), $color);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImagineTest::getImagine()
     */
    protected function getImagine()
    {
        return new Imagine();
    }
}
