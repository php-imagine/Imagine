<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Factory;

use Imagine\Factory\ClassFactory;
use Imagine\Factory\ClassFactoryInterface;
use Imagine\Test\ImagineTestCase;

class ClassFactoryTest extends ImagineTestCase
{
    /**
     * @dataProvider provideHandles
     *
     * @param string $handle
     */
    public function testCreateLayersShouldRejectImagesOfOtherDrivers($handle)
    {
        $classFactory = new ClassFactory();
        $image = $this->getMockBuilder('Imagine\Image\ImageInterface')->getMock();
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $classFactory->createLayers($handle, $image);
    }

    public function provideHandles()
    {
        return array(
            array(ClassFactoryInterface::HANDLE_GD),
            array(ClassFactoryInterface::HANDLE_GMAGICK),
            array(ClassFactoryInterface::HANDLE_IMAGICK),
        );
    }
}
