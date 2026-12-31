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
use Imagine\Image\Metadata\MetadataBag;
use Imagine\Image\Palette\RGB;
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
        $image = $this->getMockBuilder(\Imagine\Image\ImageInterface::class)->getMock();
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $classFactory->createLayers($handle, $image);
    }

    /**
     * @dataProvider provideHandles
     *
     * @param string $handle
     */
    public function testCreateDrawerShouldRejectResourcesOfOtherTypes($handle)
    {
        $classFactory = new ClassFactory();
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $classFactory->createDrawer($handle, new \stdClass());
    }

    /**
     * @dataProvider provideHandles
     *
     * @param string $handle
     */
    public function testCreateEffectsShouldRejectResourcesOfOtherTypes($handle)
    {
        $classFactory = new ClassFactory();
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $classFactory->createEffects($handle, new \stdClass());
    }

    /**
     * @dataProvider provideHandles
     *
     * @param string $handle
     */
    public function testCreateImageShouldRejectResourcesOfOtherTypes($handle)
    {
        $classFactory = new ClassFactory();
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $classFactory->createImage($handle, new \stdClass(), new RGB(), new MetadataBag());
    }

    public static function provideHandles()
    {
        return [
            [ClassFactoryInterface::HANDLE_GD],
            [ClassFactoryInterface::HANDLE_GMAGICK],
            [ClassFactoryInterface::HANDLE_IMAGICK],
        ];
    }
}
