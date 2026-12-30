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

use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\NotSupportedException;
use Imagine\Gd\DriverInfo;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Test\Image\AbstractImageTest;

/**
 * @group gd
 */
class ImageTest extends AbstractImageTest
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

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::getImagine()
     */
    protected function getImagine()
    {
        return new Imagine();
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::getImageResolution()
     */
    protected function getImageResolution(ImageInterface $image)
    {
        $resolutions = imageresolution($image->getGdResource());

        return array(
            'x' => $resolutions[0],
            'y' => $resolutions[1],
        );
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::getSamplingFactors()
     */
    protected function getSamplingFactors(ImageInterface $image)
    {
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::provideFilters()
     */
    public function provideFilters()
    {
        return array(
            array(ImageInterface::FILTER_UNDEFINED),
        );
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::providePalettes()
     */
    public function providePalettes()
    {
        return array(
            array('Imagine\Image\Palette\RGB', array(255, 0, 0)),
        );
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::provideFromAndToPalettes()
     */
    public function provideFromAndToPalettes()
    {
        return array(
            array(
                'Imagine\Image\Palette\RGB',
                'Imagine\Image\Palette\RGB',
                array(10, 10, 10),
            ),
        );
    }

    public function testDestructorCanRunMoreThanOnce()
    {
        $image = $this->getImagine()->create(new Box(1, 1));
        $image->__destruct();
        $image->__destruct();
        $this->assertInstanceOf('Imagine\Gd\Image', $image);
    }

    public function testResolutionInPixelsPerCentimeterIsRounded()
    {
        try {
            $this->getDriverInfo()->requireFeature(DriverInfo::FEATURE_EXPORTWITHCUSTOMRESOLUTION);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->create(new Box(10, 10));
        $outfile = $this->getTemporaryFilename('.png');
        // 59 pixels per centimeter are 149.86 pixels per inch
        $image->save($outfile, array(
            'resolution-units' => ImageInterface::RESOLUTION_PIXELSPERCENTIMETER,
            'resolution-x' => 59,
            'resolution-y' => 59,
        ));
        $this->assertSame(array(150, 150), imageresolution(imagecreatefrompng($outfile)));
    }

    public function testSaveWithoutExtensionFromImageCreationShouldFail()
    {
        $image = $this->getImagine()->create(new Box(20, 20));
        $path = $this->getTemporaryFilename('');
        $errors = array();
        $exception = null;
        set_error_handler(function ($level, $message) use (&$errors) {
            $errors[] = $message;

            return true;
        });
        try {
            $image->save($path);
        } catch (InvalidArgumentException $x) {
            $exception = $x;
        } finally {
            restore_error_handler();
        }
        $this->assertNotNull($exception);
        $this->assertSame(array(), $errors);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::testMaxColorsOnTransparentImage()
     */
    public function testMaxColorsOnTransparentImage()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $this->isGoingToThrowException('Imagine\Exception\NotSupportedException');
        $image->get('png', array('max_colors' => 16));
    }
}
