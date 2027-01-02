<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Gmagick;

use Imagine\Exception\NotSupportedException;
use Imagine\Gmagick\DriverInfo;
use Imagine\Gmagick\Imagine;
use Imagine\Image\Box;
use Imagine\Image\Fill\Gradient\Horizontal;
use Imagine\Image\Format;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\PaletteInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Test\Image\AbstractImageTest;

/**
 * @group gmagick
 */
class ImageTest extends AbstractImageTest
{
    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\ImagineTestCaseBase::setUpBase()
     */
    protected function setUpBase()
    {
        parent::setUpBase();
        // disable GC while https://bugs.php.net/bug.php?id=63677 is still open
        // If GC enabled, Gmagick unit tests fail
        gc_disable();
    }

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
        return $image->getGmagick()->getimageresolution();
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::getSamplingFactors()
     */
    protected function getSamplingFactors(ImageInterface $image)
    {
        return $image->getGmagick()->getSamplingFactors();
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::testMaxColorsOnTransparentImage()
     */
    public function testMaxColorsOnTransparentImage()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $this->isGoingToThrowException(\Imagine\Exception\NotSupportedException::class);
        $image->get('png', ['max_colors' => 16]);
    }

    public function testMaxColorsOnTransparentAnimation()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        $gif = $image->get('gif', ['animated' => true, 'max_colors' => 16]);
        $this->assertColorsReduced(16, $gif);
        $this->assertCount(count($image->layers()), $this->getImagine()->load($gif)->layers());
    }

    public static function jpegSamplingFactorsProvider()
    {
        if (PHP_VERSION_ID >= 70300 && PHP_VERSION_ID < 70400) {
            return parent::jpegSamplingFactorsProvider();
        }

        return [
            [[1, 1, 1], [1, 1]],
            [[2, 1, 1], [2, 1]],
        ];
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::provideFromAndToPalettes()
     */
    public static function provideFromAndToPalettes()
    {
        return [
            [
                \Imagine\Image\Palette\RGB::class,
                \Imagine\Image\Palette\CMYK::class,
                [10, 10, 10],
            ],
            [
                \Imagine\Image\Palette\CMYK::class,
                \Imagine\Image\Palette\RGB::class,
                [10, 10, 10, 0],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::providePalettes()
     */
    public static function providePalettes()
    {
        return [
            [\Imagine\Image\Palette\RGB::class, [255, 0, 0]],
            [\Imagine\Image\Palette\CMYK::class, [10, 0, 0, 0]],
        ];
    }

    /**
     * Alpha transparency is not supported by Gmagick.
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::pasteWithAlphaProvider()
     */
    public static function pasteWithAlphaProvider()
    {
        return [
            [0],
            [100],
        ];
    }

    public function testSaveWithoutPathUsesTheLastPath()
    {
        $first = $this->getTemporaryFilename('.png');
        $second = $this->getTemporaryFilename('.jpg');
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(8, 8), $palette->color('0a78c8'));
        $image->save($first);
        $image->save($second, ['max_colors' => 16]);
        $image->get('gif');
        unlink($second);

        $image->save();

        $this->assertFileExists($second);
    }

    public function testFailureToWriteJxlWithAlphaChannelIsExplained()
    {
        if (!static::getDriverInfo()->isFormatWritable(Format::ID_JXL)) {
            $this->markTestSkipped('The JXL format is not supported');
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/xparent.gif');

        $this->assertNotSame('', $image->get(Format::ID_JXL, ['alpha_channel' => ImageInterface::ALPHACHANNEL_NEVER]));
        try {
            $data = $image->get(Format::ID_JXL);
        } catch (NotSupportedException $x) {
            $this->assertNotFalse(strpos($x->getMessage(), 'alpha_channel'));

            return;
        }
        // Some GraphicsMagick versions may be able to do it
        $this->assertNotSame('', $data);
    }

    public function testAlphaOfCMYKFilesIsRemovedOnWhite()
    {
        $format = Format::ID_TIFF;
        $driverInfo = static::getDriverInfo();
        if (!$driverInfo->isFormatWritable($format) || !$driverInfo->isFormatReadable($format)) {
            $this->markTestSkipped("The {$format} format is not supported");
        }
        if (!method_exists('Gmagick', 'separateimagechannel')) {
            $this->markTestSkipped('The version of the Gmagick extension is too old');
        }
        $gmagick = new \Gmagick();
        // The same color three times: opaque, half transparent, fully transparent
        $gmagick->readimageblob("P7\nWIDTH 3\nHEIGHT 1\nDEPTH 4\nMAXVAL 255\nTUPLTYPE RGB_ALPHA\nENDHDR\n" . pack('C*', 51, 153, 204, 255, 51, 153, 204, 128, 51, 153, 204, 0));
        $gmagick->setimagecolorspace(\Gmagick::COLORSPACE_CMYK);
        $gmagick->setimageformat('TIFF');

        $image = $this->getImagine()->load($gmagick->getimageblob());

        $this->assertSame(PaletteInterface::PALETTE_CMYK, $image->palette()->name());
        $this->assertSame(\Gmagick::IMGTYPE_COLORSEPARATION, $image->getGmagick()->getimagetype());
        $this->assertSame('cmyk(80%, 40%, 20%, 20%)', (string) $image->getColorAt(new Point(0, 0)));
        $this->assertSame('cmyk(40%, 20%, 10%, 10%)', (string) $image->getColorAt(new Point(1, 0)));
        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(2, 0)));
    }

    public function testUsePaletteToCMYKRemovesTheAlphaChannel()
    {
        $format = Format::ID_TIFF;
        $driverInfo = static::getDriverInfo();
        try {
            $driverInfo->requirePaletteSupport(new CMYK());
            $driverInfo->requireFeature(DriverInfo::FEATURE_COLORPROFILES);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        if (!$driverInfo->isFormatWritable($format) || !$driverInfo->isFormatReadable($format)) {
            $this->markTestSkipped("The {$format} format is not supported");
        }
        if (!method_exists('Gmagick', 'separateimagechannel')) {
            $this->markTestSkipped('The version of the Gmagick extension is too old');
        }
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(3, 1), $palette->color('111', 50));

        $image->usePalette(new CMYK());

        // GraphicsMagick reports the alpha channel only if the image has some black
        $this->assertGreaterThan(0, $image->getColorAt(new Point(0, 0))->getKeyline());
        $saved = new \Gmagick();
        $saved->readimageblob($image->get($format));
        $this->assertSame(\Gmagick::IMGTYPE_COLORSEPARATION, $saved->getimagetype());
    }

    public function testHistogramOfCMYKImages()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-CMYK.jpg');

        $histogram = $image->histogram();

        $this->assertCount(1, $histogram);
        $this->assertSame('cmyk(99%, 0%, 31%, 23%)', (string) $histogram[0]);
    }

    public function testRotatedCMYKImagesAreStillCMYK()
    {
        if (!method_exists('Gmagick', 'separateimagechannel')) {
            $this->markTestSkipped('The version of the Gmagick extension is too old');
        }
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(20, 20), $palette->color([0, 100, 100, 0]));

        $image->rotate(45, $palette->color([20, 40, 60, 80]));

        $this->assertSame(\Gmagick::COLORSPACE_CMYK, $image->getGmagick()->getimagecolorspace());
        $this->assertSame(\Gmagick::IMGTYPE_COLORSEPARATION, $image->getGmagick()->getimagetype());
    }

    public function testCMYKImagesCantBeSavedAsJpegWithGraphicsMagick1346()
    {
        if (static::getDriverInfo()->getEngineVersion() !== '1.3.46') {
            $this->markTestSkipped('This test is only for GraphicsMagick 1.3.46');
        }
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(2, 2), $palette->color([20, 40, 60, 80]));

        $this->assertNotSame('', $image->get(Format::ID_TIFF));
        $this->isGoingToThrowException(NotSupportedException::class);
        $image->get(Format::ID_JPEG);
    }

    public function testFillCMYKImages()
    {
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(11, 2), $palette->color([50, 0, 0, 30]));
        $fill = new Horizontal(11, $palette->color([0, 0, 0, 0]), $palette->color([20, 40, 60, 80]));

        $image->fill($fill);

        $this->assertSame(\Gmagick::COLORSPACE_CMYK, $image->getGmagick()->getimagecolorspace());
        foreach ([new Point(0, 0), new Point(5, 1), new Point(10, 1)] as $point) {
            $this->assertSame((string) $fill->getColor($point), (string) $image->getColorAt($point));
        }
        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(0, 0)));
        $this->assertNotSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(10, 1)));
    }

    public function testDrawDotOnCMYKImages()
    {
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(5, 5), $palette->color([50, 0, 0, 30]));

        $image->draw()->dot(new Point(2, 2), $palette->color([20, 40, 60, 80]));

        $this->assertSame(\Gmagick::COLORSPACE_CMYK, $image->getGmagick()->getimagecolorspace());
        $this->assertSame('cmyk(20%, 40%, 60%, 80%)', (string) $image->getColorAt(new Point(2, 2)));
        $this->assertSame('cmyk(50%, 0%, 0%, 30%)', (string) $image->getColorAt(new Point(1, 2)));
        $this->assertCount(2, $image->histogram());
    }

    public function testFillRGBImagesWithCMYKColors()
    {
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(11, 2), (new RGB())->color('f00'));

        $image->fill(new Horizontal(11, $palette->color([20, 40, 60, 80]), $palette->color([20, 40, 60, 80])));

        $this->assertSame(\Gmagick::COLORSPACE_RGB, $image->getGmagick()->getimagecolorspace());
        $this->assertSame('#291f14', (string) $image->getColorAt(new Point(0, 0)));
        $this->assertSame('#291f14', (string) $image->getColorAt(new Point(10, 1)));
        $this->assertCount(1, $image->histogram());
    }

    public function testRotateRGBImagesWithCMYKBackground()
    {
        $image = $this->getImagine()->create(new Box(20, 20), (new RGB())->color('f00'));

        $image->rotate(45, (new CMYK())->color([20, 40, 60, 80]));

        $this->assertSame(\Gmagick::COLORSPACE_RGB, $image->getGmagick()->getimagecolorspace());
        $this->assertSame('#291f14', (string) $image->getColorAt(new Point(0, 0)));
        $size = $image->getSize();
        $this->assertSame('#ff0000', (string) $image->getColorAt(new Point($size->getWidth() >> 1, $size->getHeight() >> 1)));
    }
}
