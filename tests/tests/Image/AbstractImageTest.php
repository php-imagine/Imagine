<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image;

use Imagine\Driver\Info;
use Imagine\Driver\InfoProvider;
use Imagine\Exception\NotSupportedException;
use Imagine\Filter\Basic\Autorotate;
use Imagine\Image\Box;
use Imagine\Image\Fill\Gradient\Horizontal;
use Imagine\Image\Fill\Gradient\Vertical;
use Imagine\Image\Format;
use Imagine\Image\ImageInterface;
use Imagine\Image\Metadata\ExifMetadataReader;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Palette\Grayscale;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Image\Point\Center;
use Imagine\Image\PointSigned;
use Imagine\Image\Profile;
use Imagine\Test\ImagineTestCase;
use Imagine\Test\Utils\MemoryStreamWrapper;
use Imagine\Utils\ErrorHandling;

abstract class AbstractImageTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @return \Imagine\Image\ImagineInterface
     */
    abstract protected function getImagine();

    /**
     * @param ImageInterface $image
     *
     * @return array|null
     */
    abstract protected function getImageResolution(ImageInterface $image);

    /**
     * @param ImageInterface $image
     *
     * @return array|null
     */
    abstract protected function getSamplingFactors(ImageInterface $image);

    public function testPaletteIsRGBIfRGBImage()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $this->assertInstanceOf('Imagine\Image\Palette\RGB', $image->palette());
    }

    public function testPaletteIsCMYKIfCMYKImage()
    {
        try {
            $this->getDriverInfo()->requirePaletteSupport(new CMYK());
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-CMYK.jpg');
        $this->assertInstanceOf('Imagine\Image\Palette\CMYK', $image->palette());
    }

    public function testPaletteIsGrayIfGrayImage()
    {
        try {
            $this->getDriverInfo()->requirePaletteSupport(new Grayscale());
            $this->getDriverInfo()->requireFeature(Info::FEATURE_DETECTGRAYCOLORSPACE);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-grayscale.jpg');
        $this->assertInstanceOf('Imagine\Image\Palette\Grayscale', $image->palette());
    }

    public function testDefaultPaletteCreationIsRGB()
    {
        $image = $this->getImagine()->create(new Box(10, 10));
        $this->assertInstanceOf('Imagine\Image\Palette\RGB', $image->palette());
    }

    /**
     * @dataProvider providePalettes
     *
     * @param mixed $paletteClass
     * @param mixed $input
     */
    public function testPaletteAssociatedIsRelatedToGivenColor($paletteClass, $input)
    {
        $palette = new $paletteClass();
        // @var \Imagine\Image\Palette\PaletteInterface $palette
        $palette->profile();

        $image = $this
            ->getImagine()
            ->create(new Box(10, 10), $palette->color($input));

        $image->palette()->profile();
        $this->assertEquals($palette, $image->palette());
    }

    public function providePalettes()
    {
        return array(
            array('Imagine\Image\Palette\RGB', array(255, 0, 0)),
            array('Imagine\Image\Palette\CMYK', array(10, 0, 0, 0)),
            array('Imagine\Image\Palette\Grayscale', array(25)),
        );
    }

    /**
     * @dataProvider provideFromAndToPalettes
     *
     * @param string $from
     * @param string $to
     * @param int[] $color
     */
    public function testUsePalette($from, $to, $color)
    {
        $palette = new $from();

        $image = $this
            ->getImagine()
            ->create(new Box(10, 10), $palette->color($color));

        $targetPalette = new $to();

        $image->usePalette($targetPalette);

        $this->assertEquals($targetPalette, $image->palette());

        if ($targetPalette instanceof RGB) {
            $image->draw()->dot(new Point(1, 0), $targetPalette->color('FF0000'));
        }

        $suffix = array();
        $tmp = explode('\\', $from);
        $suffix[] = array_pop($tmp);
        $tmp = explode('\\', $to);
        $suffix[] = array_pop($tmp);
        $suffix[] = implode('-', $color);
        $filename = $this->getTemporaryFilename(implode('-', $suffix) . '.jpg');
        $image->save($filename);

        $image = $this->getImagine()->open($filename);

        $this->assertInstanceOf($to, $image->palette());
    }

    public function testSaveWithoutFormatShouldSaveInOriginalFormat()
    {
        if (!extension_loaded('exif')) {
            $this->markTestSkipped('The EXIF extension is required for this test');
        }

        $tmpFile = $this->getTemporaryFilename('');

        $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg')
            ->save($tmpFile);

        $data = exif_read_data($tmpFile);
        $this->assertEquals('image/jpeg', $data['MimeType']);
    }

    public function testSaveWithoutPathFileFromImageLoadShouldBeOkay()
    {
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        $tmpFile = $this->getTemporaryFilename('.png');

        copy($source, $tmpFile);

        $this->assertEquals(md5_file($source), md5_file($tmpFile));

        $this
            ->getImagine()
            ->open($tmpFile)
            ->resize(new Box(20, 20))
            ->save();

        $this->assertNotEquals(md5_file($source), md5_file($tmpFile));
    }

    public function testSaveWithoutPathFileFromImageCreationShouldFail()
    {
        $this->isGoingToThrowException('Imagine\Exception\RuntimeException');
        $image = $this->getImagine()->create(new Box(20, 20));
        $image->save();
    }

    public function testWebpLosslessCanBeDisabled()
    {
        if (!$this->getDriverInfo()->isFormatSupported(Format::ID_WEBP)) {
            $this->markTestSkipped('The WebP format is not supported');
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $lossy = $image->get(Format::ID_WEBP, array('webp_lossless' => false));
        $lossless = $image->get(Format::ID_WEBP, array('webp_lossless' => true));
        $this->assertLessThan(strlen($lossless), strlen($lossy));
    }

    public function provideFromAndToPalettes()
    {
        return array(
            array(
                'Imagine\Image\Palette\RGB',
                'Imagine\Image\Palette\CMYK',
                array(10, 10, 10),
            ),
            array(
                'Imagine\Image\Palette\RGB',
                'Imagine\Image\Palette\Grayscale',
                array(10, 10, 10),
            ),
            array(
                'Imagine\Image\Palette\CMYK',
                'Imagine\Image\Palette\RGB',
                array(10, 10, 10, 0),
            ),
            array(
                'Imagine\Image\Palette\CMYK',
                'Imagine\Image\Palette\Grayscale',
                array(10, 10, 10, 0),
            ),
            array(
                'Imagine\Image\Palette\Grayscale',
                'Imagine\Image\Palette\RGB',
                array(10),
            ),
            array(
                'Imagine\Image\Palette\Grayscale',
                'Imagine\Image\Palette\CMYK',
                array(10),
            ),
        );
    }

    public function testProfile()
    {
        if ($this->getDriverInfo()->hasFeature(Info::FEATURE_COLORPROFILES)) {
            if (method_exists($this, 'expectNotToPerformAssertions')) {
                $this->expectNotToPerformAssertions();
            }
        } else {
            $this->isGoingToThrowException('Imagine\Exception\RuntimeException');
        }
        $this
            ->getImagine()
            ->create(new Box(10, 10))
            ->profile(Profile::fromPath(IMAGINE_TEST_SRCFOLDER . '/resources/Adobe/RGB/VideoHD.icc'));
    }

    public function testRotateWithNoBackgroundColor()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_ROTATEIMAGEWITHCORRECTSIZE);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $image->rotate(90);

        $size = $image->getSize();

        $this->assertSame(126, $size->getWidth());
        $this->assertSame(364, $size->getHeight());
    }

    public function testRotateWithTransparency()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg');
        $color = $image->rotate(45, $image->palette()->color('#fff', 0))->getColorAt(new Point(0, 0));
        $this->assertSame(0, $color->getAlpha());
    }

    public function testRotateWithCrop()
    {
        $palette = new RGB();
        $color = $this
            ->getImagine()
            ->create(new Box(100, 100), $palette->color('#f00'))
            ->rotate(45, $palette->color('#fff'))
            ->crop(new Point(0, 0), new Box(100, 100))
            ->getColorAt(new Point(0, 50));
        $this->assertSame('#ffffff', (string) $color);
    }

    /**
     * @doesNotPerformAssertions
     */
    public function testCopyResizedImageToImage()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $size = $image->getSize();

        $image->paste(
            $image->copy()
                    ->resize($size->scale(0.5))
                    ->flipVertically(),
            new Center($size)
        );
    }

    /**
     * @dataProvider provideFilters
     *
     * @param mixed $filter
     *
     * @doesNotPerformAssertions
     */
    public function testResizeWithVariousFilters($filter)
    {
        $factory = $this->getImagine();
        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');

        $image->resize(new Box(30, 30), $filter);
    }

    public function testResizeWithInvalidFilter()
    {
        $factory = $this->getImagine();
        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');

        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $image->resize(new Box(30, 30), 'no filter');
    }

    public function provideFilters()
    {
        return array(
            array(ImageInterface::FILTER_UNDEFINED),
            array(ImageInterface::FILTER_POINT),
            array(ImageInterface::FILTER_BOX),
            array(ImageInterface::FILTER_TRIANGLE),
            array(ImageInterface::FILTER_HERMITE),
            array(ImageInterface::FILTER_HANNING),
            array(ImageInterface::FILTER_HAMMING),
            array(ImageInterface::FILTER_BLACKMAN),
            array(ImageInterface::FILTER_GAUSSIAN),
            array(ImageInterface::FILTER_QUADRATIC),
            array(ImageInterface::FILTER_CUBIC),
            array(ImageInterface::FILTER_CATROM),
            array(ImageInterface::FILTER_MITCHELL),
            array(ImageInterface::FILTER_LANCZOS),
            array(ImageInterface::FILTER_BESSEL),
            array(ImageInterface::FILTER_SINC),
        );
    }

    public function testThumbnailShouldReturnACopy()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $thumbnail = $image->thumbnail(new Box(20, 20));

        $this->assertNotSame($image, $thumbnail);

        $thumbnail = $image->thumbnail(new Box(20, 20), ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_FLAG_NOCLONE);
        $this->assertSame($image, $thumbnail);
    }

    public function testThumbnailWithInvalidSettingShouldThrowAnException()
    {
        $factory = $this->getImagine();
        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException', 'Invalid setting specified');
        $image->thumbnail(new Box(20, 20), 'boumboum');
    }

    public function testThumbnailWithInvalidModeShouldThrowAnException()
    {
        $factory = $this->getImagine();
        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException', 'Only one mode should be specified');
        $image->thumbnail(new Box(20, 20), ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_OUTBOUND);
    }

    public function testResizeShouldReturnTheImage()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        $resized = $image->resize(new Box(20, 20));

        $this->assertSame($image, $resized);
    }

    /**
     * @dataProvider provideDimensionsAndModesForThumbnailGeneration
     *
     * @param mixed $sourceW
     * @param mixed $sourceH
     * @param mixed $thumbW
     * @param mixed $thumbH
     * @param mixed $settings
     * @param mixed $expectedW
     * @param mixed $expectedH
     */
    public function testThumbnailGeneration($sourceW, $sourceH, $thumbW, $thumbH, $settings, $expectedW, $expectedH)
    {
        $factory = $this->getImagine();
        $image = $factory->create(new Box($sourceW, $sourceH));
        $thumb = $image->thumbnail(new Box($thumbW, $thumbH), $settings);
        $size = $thumb->getSize();

        $this->assertEquals($expectedW, $size->getWidth());
        $this->assertEquals($expectedH, $size->getHeight());
    }

    public function provideDimensionsAndModesForThumbnailGeneration()
    {
        return array(
            // support previous values of setting constants
            array(320, 240, 32, 48, 'inset', 32, round(32 * 240 / 320)),
            array(320, 240, 32, 48, 'outbound', 32, 48),

            // landscape with smaller portrait
            array(320, 240, 32, 48, ImageInterface::THUMBNAIL_INSET, 32, round(32 * 240 / 320)),
            array(320, 240, 32, 48, ImageInterface::THUMBNAIL_OUTBOUND, 32, 48),
            // landscape with smaller landscape
            array(320, 240, 32, 16, ImageInterface::THUMBNAIL_INSET, round(16 * 320 / 240), 16),
            array(320, 240, 32, 16, ImageInterface::THUMBNAIL_OUTBOUND, 32, 16),

            // portrait with smaller portrait
            array(240, 320, 24, 48, ImageInterface::THUMBNAIL_INSET, 24, round(24 * 320 / 240)),
            array(240, 320, 24, 48, ImageInterface::THUMBNAIL_OUTBOUND, 24, 48),
            // portrait with smaller landscape
            array(240, 320, 24, 16, ImageInterface::THUMBNAIL_INSET, round(16 * 240 / 320), 16),
            array(240, 320, 24, 16, ImageInterface::THUMBNAIL_OUTBOUND, 24, 16),

            // landscape with larger portrait
            array(32, 24, 320, 300, ImageInterface::THUMBNAIL_INSET, 32, 24),
            array(32, 24, 320, 300, ImageInterface::THUMBNAIL_OUTBOUND, 32, 24),
            // landscape with larger landscape
            array(32, 24, 320, 200, ImageInterface::THUMBNAIL_INSET, 32, 24),
            array(32, 24, 320, 200, ImageInterface::THUMBNAIL_OUTBOUND, 32, 24),

            // portrait with larger portrait
            array(24, 32, 240, 300, ImageInterface::THUMBNAIL_INSET, 24, 32),
            array(24, 32, 240, 300, ImageInterface::THUMBNAIL_OUTBOUND, 24, 32),
            // portrait with larger landscape
            array(24, 32, 240, 400, ImageInterface::THUMBNAIL_INSET, 24, 32),
            array(24, 32, 240, 400, ImageInterface::THUMBNAIL_OUTBOUND, 24, 32),

            // landscape with larger portrait (allow upscale)
            array(32, 24, 320, 300, ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 320, round(24 * 320 / 32)),
            array(32, 24, 320, 300, ImageInterface::THUMBNAIL_OUTBOUND | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 320, 300),
            // landscape with larger landscape (allow upscale)
            array(32, 24, 320, 200, ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_FLAG_UPSCALE, round(32 * 200 / 24), 200),
            array(32, 24, 320, 200, ImageInterface::THUMBNAIL_OUTBOUND | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 320, 200),

            // portrait with larger portrait (allow upscale)
            array(24, 32, 240, 300, ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_FLAG_UPSCALE, round(24 * 300 / 32), 300),
            array(24, 32, 240, 300, ImageInterface::THUMBNAIL_OUTBOUND | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 240, 300),
            // portrait with larger landscape (allow upscale)
            array(24, 32, 240, 400, ImageInterface::THUMBNAIL_INSET | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 240, round(32 * 240 / 24)),
            array(24, 32, 240, 400, ImageInterface::THUMBNAIL_OUTBOUND | ImageInterface::THUMBNAIL_FLAG_UPSCALE, 240, 400),

            // landscape with intersect portrait
            array(320, 240, 340, 220, ImageInterface::THUMBNAIL_INSET, round(220 * 320 / 240), 220),
            array(320, 240, 340, 220, ImageInterface::THUMBNAIL_OUTBOUND, 320, 220),
            // landscape with intersect portrait
            array(320, 240, 300, 360, ImageInterface::THUMBNAIL_INSET, 300, round(300 / 320 * 240)),
            array(320, 240, 300, 360, ImageInterface::THUMBNAIL_OUTBOUND, 300, 240),
        );
    }

    public function testThumbnailGenerationToDimensionsLargestThanSource()
    {
        $test_image = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        $test_image_width = 364;
        $test_image_height = 126;
        $width = $test_image_width + 1;
        $height = $test_image_height + 1;

        $factory = $this->getImagine();
        $image = $factory->open($test_image);
        $size = $image->getSize();

        $this->assertEquals($test_image_width, $size->getWidth());
        $this->assertEquals($test_image_height, $size->getHeight());

        $inset = $image->thumbnail(new Box($width, $height), ImageInterface::THUMBNAIL_INSET);
        $size = $inset->getSize();
        unset($inset);

        $this->assertEquals($test_image_width, $size->getWidth());
        $this->assertEquals($test_image_height, $size->getHeight());

        $outbound = $image->thumbnail(new Box($width, $height), ImageInterface::THUMBNAIL_OUTBOUND);
        $size = $outbound->getSize();
        unset($outbound);
        unset($image);

        $this->assertEquals($test_image_width, $size->getWidth());
        $this->assertEquals($test_image_height, $size->getHeight());
    }

    public function testCropResizeFlip()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png')
            ->crop(new Point(0, 0), new Box(126, 126))
            ->resize(new Box(200, 200))
            ->flipHorizontally();

        $size = $image->getSize();

        unset($image);

        $this->assertEquals(200, $size->getWidth());
        $this->assertEquals(200, $size->getHeight());
    }

    public function testCropImageWithPageOffset()
    {
        $imagine = $this->getImagine();
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        // Same image, with an oFFs chunk (added after the IHDR chunk) that places it at 40,30 in its page
        $png = file_get_contents($source);
        $offset = pack('NNC', 40, 30, 0);
        $sourceWithOffset = $this->getTemporaryFilename('.png');
        file_put_contents($sourceWithOffset, substr($png, 0, 33) . pack('N', strlen($offset)) . 'oFFs' . $offset . pack('N', crc32('oFFs' . $offset)) . substr($png, 33));

        $start = new Point(100, 30);
        $size = new Box(120, 60);
        $this->assertSame(
            self::samplePixels($imagine->open($source)->crop($start, $size)),
            self::samplePixels($imagine->open($sourceWithOffset)->crop($start, $size))
        );

        $image = $imagine->open($sourceWithOffset);
        $size = $image->getSize();
        $this->assertSame((string) $size, (string) $image->crop(new Point(0, 0), $size)->getSize());

        $size = new Box(80, 80);
        $this->assertSame(
            self::samplePixels($imagine->open($source)->thumbnail($size, ImageInterface::THUMBNAIL_OUTBOUND)),
            self::samplePixels($imagine->open($sourceWithOffset)->thumbnail($size, ImageInterface::THUMBNAIL_OUTBOUND))
        );
    }

    public function testAutorotateResetsOrientation()
    {
        if (!ExifMetadataReader::isSupported()) {
            $this->markTestSkipped('The EXIF metadata reader is not supported');
        }
        $imagine = $this->getImagine();
        $imagine->setMetadataReader(new ExifMetadataReader());
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/exifOrientation/90.jpg');
        $original = $image->copy();
        $filter = new Autorotate();
        $this->assertSame(array(90), $filter->getTransformations($image));

        $filter->apply($image);
        $this->assertSame(array(), $filter->getTransformations($image));
        $this->assertSame(array(90), $filter->getTransformations($original));

        $filename = $this->getTemporaryFilename('.jpg');
        $image->save($filename);
        $this->assertSame(array(), $filter->getTransformations($imagine->open($filename)));

        $original->save($filename);
        $saved = $imagine->open($filename)->metadata();
        if (isset($saved['ifd0.Orientation'])) {
            $this->assertSame(6, $saved['ifd0.Orientation']);
        }
    }

    public function testOpenAndSaveWithStreamWrapper()
    {
        $imagine = $this->getImagine();
        MemoryStreamWrapper::register();
        try {
            MemoryStreamWrapper::$files['imaginetest://bucket/source.png'] = file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
            $image = $imagine->open('imaginetest://bucket/source.png');
            $this->assertSame('364x126 px', (string) $image->getSize());

            $image->save('imaginetest://bucket/saved.jpg');
            $image->save('imaginetest://bucket/saved', array('format' => 'gif'));
            $files = MemoryStreamWrapper::$files;
        } finally {
            MemoryStreamWrapper::unregister();
        }
        $this->assertArrayHasKey('imaginetest://bucket/saved.jpg', $files);
        $this->assertSame("\xFF\xD8\xFF", substr($files['imaginetest://bucket/saved.jpg'], 0, 3));
        $this->assertSame('364x126 px', (string) $imagine->load($files['imaginetest://bucket/saved.jpg'])->getSize());
        $this->assertArrayHasKey('imaginetest://bucket/saved', $files);
        $this->assertSame('GIF8', substr($files['imaginetest://bucket/saved'], 0, 4));
    }

    public function testCreateAndSaveEmptyImage()
    {
        $factory = $this->getImagine();

        $palette = new RGB();

        $image = $factory->create(new Box(400, 300), $palette->color('000'));

        $size = $image->getSize();

        unset($image);

        $this->assertEquals(400, $size->getWidth());
        $this->assertEquals(300, $size->getHeight());
    }

    public function testCreateTransparentGradient()
    {
        $factory = $this->getImagine();

        $palette = new RGB();

        $size = new Box(100, 50);
        $image = $factory->create($size, $palette->color('f00'));

        $image->paste(
            $factory->create($size, $palette->color('ff0'))
                    ->applyMask(
                        $factory->create($size)
                            ->fill(
                                new Horizontal(
                                    $image->getSize()->getWidth(),
                                    $palette->color('fff'),
                                    $palette->color('000')
                                )
                            )
                    ),
            new Point(0, 0)
        );

        $size = $image->getSize();

        unset($image);

        $this->assertEquals(100, $size->getWidth());
        $this->assertEquals(50, $size->getHeight());
    }

    public function testLayersShouldBeTheOnesOfTheDriver()
    {
        $image = $this->getImagine()->create(new Box(1, 1));
        $classFactory = $this->getMockBuilder('Imagine\Factory\ClassFactoryInterface')->getMock();
        $classFactory
            ->expects($this->any())
            ->method('createLayers')
            ->will($this->returnValue($this->getMockBuilder('Imagine\Image\LayersInterface')->getMock()))
        ;
        $image->setClassFactory($classFactory);
        $this->isGoingToThrowException('Imagine\Exception\RuntimeException');
        $image->layers();
    }

    public function testMask()
    {
        $factory = $this->getImagine();
        $palette = new RGB();
        $box = new Box(3, 1);

        // Create 3x1 px red image
        $image = $factory->create($box, $palette->color('f00')); // red bg

        // Create 3x1 mask with px values: [000, 808080, fff]
        $mask = $factory->create($box, $palette->color('000')); // black bg
        $mask->draw()
            ->dot(new Point(1, 0), $palette->color('808080'))
            ->dot(new Point(2, 0), $palette->color('fff'));

        $image->applyMask($mask);

        // Test all pixel values
        $px = $image->getColorAt(new Point(0, 0));
        $this->assertEquals(100, $px->getAlpha());
        $this->assertEquals(255, $px->getValue(ColorInterface::COLOR_RED));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_GREEN));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_BLUE));

        $px = $image->getColorAt(new Point(1, 0));
        $this->assertEquals(50, $px->getAlpha());
        $this->assertEquals(255, $px->getValue(ColorInterface::COLOR_RED));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_GREEN));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_BLUE));

        $px = $image->getColorAt(new Point(2, 0));
        $this->assertEquals(0, $px->getAlpha());
        $this->assertEquals(255, $px->getValue(ColorInterface::COLOR_RED));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_GREEN));
        $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_BLUE));
    }

    public function testMaskKeepsExistingTransparency()
    {
        $factory = $this->getImagine();
        $palette = new RGB();
        $box = new Box(3, 1);
        $image = $factory->create($box, $palette->color('f00'));

        $mask = $factory->create($box, $palette->color('000'));
        $mask->draw()
            ->dot(new Point(1, 0), $palette->color('808080'))
            ->dot(new Point(2, 0), $palette->color('fff'));
        $image->applyMask($mask);

        // The alpha is now 100, 50, 0: a second mask can only make the pixels more transparent
        $mask = $factory->create($box, $palette->color('000'));
        $mask->draw()
            ->dot(new Point(0, 0), $palette->color('808080'))
            ->dot(new Point(1, 0), $palette->color('808080'));
        $image->applyMask($mask);

        foreach (array(50, 25, 0) as $x => $expectedAlpha) {
            $px = $image->getColorAt(new Point($x, 0));
            $this->assertGreaterThanOrEqual($expectedAlpha - 1, $px->getAlpha(), "Alpha at x = {$x}");
            $this->assertLessThanOrEqual($expectedAlpha + 1, $px->getAlpha(), "Alpha at x = {$x}");
            $this->assertEquals(255, $px->getValue(ColorInterface::COLOR_RED));
            $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_GREEN));
            $this->assertEquals(0, $px->getValue(ColorInterface::COLOR_BLUE));
        }
    }

    public function testColorHistogram()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');

        $this->assertCount(6438, $image->histogram());
    }

    public function testImageResolutionChange()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_EXPORTWITHCUSTOMRESOLUTION);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/resize/210-design-19933.jpg');
        $outfile = $this->getTemporaryFilename('.jpg');
        $image->save($outfile, array(
            'resolution-units' => ImageInterface::RESOLUTION_PIXELSPERINCH,
            'resolution-x' => 144,
            'resolution-y' => 144,
        ));

        if ($imagine instanceof \Imagine\Imagick\Imagine) {
            $i = new \Imagick($outfile);
            $info = $i->identifyimage();
            $this->assertEquals(144, $info['resolution']['x']);
            $this->assertEquals(144, $info['resolution']['y']);
        }
        if ($imagine instanceof \Imagine\Gmagick\Imagine) {
            $i = new \Gmagick($outfile);
            $info = $i->getimageresolution();
            $this->assertEquals(144, $info['x']);
            $this->assertEquals(144, $info['y']);
        }
        if ($imagine instanceof \Imagine\Gd\Imagine) {
            $this->assertSame(array(144, 144), imageresolution(imagecreatefromjpeg($outfile)));
        }
    }

    public function inOutResultProvider()
    {
        return array(
            array('trans', 'png', 'png'),
            array('trans', 'png', 'gif'),
            array('trans', 'png', 'jpg'),
            array('anima', 'gif', 'png'),
            array('anima', 'gif', 'gif'),
            array('anima', 'gif', 'jpg'),
            array('trans', 'gif', 'png'),
            array('trans', 'gif', 'gif'),
            array('trans', 'gif', 'jpg'),
            array('large', 'jpg', 'png'),
            array('large', 'jpg', 'gif'),
            array('large', 'jpg', 'jpg'),
        );
    }

    /**
     * @dataProvider inOutResultProvider
     *
     * @param string $file
     * @param string $in
     * @param string $out
     *
     * @doesNotPerformAssertions
     */
    public function testInOutResult($file, $in, $out)
    {
        $factory = $this->getImagine();
        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . "/{$file}.{$in}");
        $thumb = $image->thumbnail(new Box(50, 50), ImageInterface::THUMBNAIL_OUTBOUND);
        $filename = $this->getTemporaryFilename("{$file}-{$in}.{$out}");
        $thumb->save($filename);
    }

    public function testLayerReturnsALayerInterface()
    {
        $factory = $this->getImagine();

        $image = $factory->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');

        $this->assertInstanceOf('Imagine\\Image\\LayersInterface', $image->layers());
    }

    public function testCountAMonoLayeredImage()
    {
        $this->assertCount(1, $this->getMonoLayeredImage()->layers());
    }

    public function testCountAMultiLayeredImage()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $this->assertGreaterThan(1, count($this->getMultiLayeredImage()->layers()));
    }

    public function testLayerOnMonoLayeredImage()
    {
        foreach ($this->getMonoLayeredImage()->layers() as $layer) {
            $this->assertInstanceOf('Imagine\\Image\\ImageInterface', $layer);
            $this->assertCount(1, $layer->layers());
        }
    }

    public function testLayerOnMultiLayeredImage()
    {
        foreach ($this->getMultiLayeredImage()->layers() as $layer) {
            $this->assertInstanceOf('Imagine\\Image\\ImageInterface', $layer);
            $this->assertCount(1, $layer->layers());
        }
    }

    public function testChangeColorSpaceAndStripImage()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_COLORPROFILES);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $palette = new RGB();
        $color = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-CMYK.jpg')
            ->usePalette($palette)
            ->strip()
            ->getColorAt(new Point(0, 0));

        $this->assertColorSimilar($palette->color('#0082a2'), $color, '', 1.4143, false);
    }

    public function testStripImageWithInvalidProfile()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_COLORPROFILES);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/invalid-icc-profile.jpg');

        $color = $image->getColorAt(new Point(0, 0));
        $image->strip();
        $afterColor = $image->getColorAt(new Point(0, 0));

        $this->assertEquals((string) $color, (string) $afterColor);
    }

    public function testGetColorAt()
    {
        $color = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/65-percent-black.png')
            ->getColorAt(new Point(0, 0));

        $this->assertEquals('#000000', (string) $color);
        $this->assertFalse($color->isOpaque());
        $this->assertEquals('65', $color->getAlpha());
    }

    public function testGetColorAtGrayScale()
    {
        $color = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-grayscale.jpg')
            ->getColorAt(new Point(0, 0));

        $this->assertEquals('#4d4d4d', (string) $color);
        $this->assertTrue($color->isOpaque());
    }

    public function testGetColorAtCMYK()
    {
        try {
            $this->getDriverInfo()->requirePaletteSupport(new CMYK());
            $this->getDriverInfo()->requireFeature(Info::FEATURE_GETCMYKCOLORSCORRECTLY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $color = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-CMYK.jpg')
            ->getColorAt(new Point(0, 0));

        $this->assertEquals('cmyk(99%, 0%, 31%, 23%)', (string) $color);
        $this->assertTrue($color->isOpaque());
    }

    public function testGetColorAtOpaque()
    {
        $color = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/100-percent-black.png')
            ->getColorAt(new Point(0, 0));

        $this->assertEquals('#000000', (string) $color);
        $this->assertTrue($color->isOpaque());

        $this->assertSame(0, $color->getRed());
        $this->assertSame(0, $color->getGreen());
        $this->assertSame(0, $color->getBlue());
    }

    public function testStripGBRImageHasGoodColors()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_COLORPROFILES);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this
            ->getImagine()
            ->open(IMAGINE_TEST_FIXTURESFOLDER . '/pixel-GBR.jpg')
            ->strip();
        $color = $image->getColorAt(new Point(0, 0));

        $this->assertColorSimilar($image->palette()->color('#d07560'), $color, '', 1);
    }

    /**
     * Test whether a simple action such as resizing a GIF works
     * Using the original animated GIF and a slightly more complex one as reference
     * anima2.gif courtesy of Cyndi Norrie (http://cyndipop.tumblr.com/) via 15 Folds (http://15folds.com).
     *
     * @doesNotPerformAssertions
     */
    public function testResizeAnimatedGifResizeResult()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $imagine = $this->getImagine();

        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');

        // The frames must be coalesced first
        if ($this->getDriverInfo()->hasFeature(Info::FEATURE_COALESCELAYERS)) {
            $image->layers()->coalesce();
        }

        foreach ($image->layers() as $frame) {
            $frame->resize(new Box(121, 124));
        }

        $filename = $this->getTemporaryFilename('anima.gif');
        $image->save($filename, array('animated' => true));

        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima2.gif');

        // The frames must be coalesced first
        if ($this->getDriverInfo()->hasFeature(Info::FEATURE_COALESCELAYERS)) {
            $image->layers()->coalesce();
        }

        foreach ($image->layers() as $frame) {
            $frame->resize(new Box(200, 144));
        }

        $filename = $this->getTemporaryFilename('anima2.gif');
        $image->save($filename, array('animated' => true));
    }

    public function testMetadataReturnsMetadataInstance()
    {
        $this->assertInstanceOf('Imagine\Image\Metadata\MetadataBag', $this->getMonoLayeredImage()->metadata());
    }

    public function cloneWorksProvider()
    {
        return array(
            array(true),
            array(false),
        );
    }

    /**
     * @dataProvider cloneWorksProvider
     *
     * @param mixed $withCopy
     */
    public function testCloneWorks($withCopy)
    {
        $size = new Box(5, 10);
        $image = $this->getImagine()->create($size);
        $palette = $image->palette();
        $metadata = $image->metadata();
        $layers = $image->layers();
        if ($withCopy) {
            $clone = $image->copy();
        } else {
            $clone = clone $image;
        }
        $this->assertEquals($size, $clone->getSize());
        $this->assertNotSame($palette, $clone->palette());
        $this->assertNotSame($metadata, $clone->metadata());
        $this->assertNotSame($layers, $clone->layers());
        $this->assertEquals($layers->key(), $clone->layers()->key());
        unset($clone);
        $this->assertEquals($size, $image->getSize());
        $this->assertSame($palette, $image->palette());
        $this->assertSame($metadata, $image->metadata());
        $this->assertSame($layers, $image->layers());
    }

    public function testImageSizeOnAnimatedGif()
    {
        $imagine = $this->getImagine();

        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima3.gif');

        $size = $image->getSize();

        $this->assertEquals(300, $size->getWidth());
        $this->assertEquals(200, $size->getHeight());
    }

    /**
     * @dataProvider provideVariousSources
     *
     * @param mixed $source
     */
    public function testResolutionOnSave($source)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_EXPORTWITHCUSTOMRESOLUTION);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $file = $this->getTemporaryFilename(basename($source) . '.jpg');

        $image = $this->getImagine()->open($source);
        $image->save($file, array(
            'resolution-units' => ImageInterface::RESOLUTION_PIXELSPERINCH,
            'resolution-x' => 150,
            'resolution-y' => 120,
            'resampling-filter' => ImageInterface::FILTER_LANCZOS,
        ));

        $saved = $this->getImagine()->open($file);
        $this->assertEquals(array('x' => 150, 'y' => 120), $this->getImageResolution($saved));
    }

    public function provideVariousSources()
    {
        $result = array(
            array(IMAGINE_TEST_FIXTURESFOLDER . '/100-percent-black.png'),
        );
        // Data providers run before the tests of a missing driver are skipped: do not create the driver here
        if (static::getDriverInfo(false) instanceof \Imagine\Imagick\DriverInfo) {
            $result[] = array(IMAGINE_TEST_FIXTURESFOLDER . '/example.svg');
        }

        return $result;
    }

    public function testFillAlphaPrecision()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $imagine = $this->getImagine();
        $palette = new RGB();
        $image = $imagine->create(new Box(1, 1), $palette->color('#f00'));
        $fill = new Horizontal(100, $palette->color('#f00', 17), $palette->color('#f00', 73));
        $image->fill($fill);

        $actualColor = $image->getColorAt(new Point(0, 0));
        $this->assertEquals(17, $actualColor->getAlpha());
    }

    public function testFillOpaqueImageWithTransparentGradient()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $imagine = $this->getImagine();
        $palette = new RGB();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg')->crop(new Point(0, 0), new Box(10, 10));
        $image->fill(new Horizontal(10, $palette->color('#f00', 20), $palette->color('#0f0', 80)));

        // The transparency must be kept when saving images loaded from formats without alpha channel
        $reloaded = $imagine->load($image->get('png'));
        $this->assertColorSimilar($palette->color('#f00', 20), $reloaded->getColorAt(new Point(0, 0)), '', 1);
        $this->assertColorSimilar($palette->color('#19e600', 74), $reloaded->getColorAt(new Point(9, 0)), '', 1);
    }

    /**
     * @dataProvider provideOpaqueGradients
     *
     * @param \Imagine\Image\Fill\Gradient\Linear $fill
     */
    public function testFillWithOpaqueGradient($fill)
    {
        $image = $this->getImagine()->create(new Box(40, 20))->fill($fill);

        // The drivers may draw the gradient in their own way, but the colors must be the ones of the gradient
        for ($y = 0; $y < 20; $y++) {
            foreach (array($y * 2, $y * 2 + 1) as $x) {
                $point = new Point($x, $y);
                $this->assertColorSimilar($fill->getColor($point), $image->getColorAt($point), "Wrong color at {$x}, {$y}", 2);
            }
        }
    }

    /**
     * @return array[]
     */
    public function provideOpaqueGradients()
    {
        $palette = new RGB();
        $start = $palette->color('#f00');
        $end = $palette->color('#00f');

        return array(
            'horizontal, as long as the image' => array(new Horizontal(40, $start, $end)),
            'horizontal, shorter than the image' => array(new Horizontal(10, $start, $end)),
            'horizontal, longer than the image' => array(new Horizontal(100, $start, $end)),
            'vertical, as long as the image' => array(new Vertical(20, $start, $end)),
            'vertical, shorter than the image' => array(new Vertical(10, $start, $end)),
            'vertical, longer than the image' => array(new Vertical(100, $start, $end)),
        );
    }

    public function testImageCreatedAlpha()
    {
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(1, 1), $palette->color('#7f7f7f', 10));
        $actualColor = $image->getColorAt(new Point(0, 0));

        $this->assertEquals('#7f7f7f', (string) $actualColor);
        $this->assertEquals(10, $actualColor->getAlpha());
    }

    /**
     * @dataProvider imageAlphaLoadedProvider
     *
     * @param mixed $path
     */
    public function testImageAlphaLoaded($path)
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/alpha/' . $path);
        $size = $image->getSize();
        $this->assertSame('5x1', "{$size->getWidth()}x{$size->getHeight()}", 'Checking size of loaded image');
        foreach (array(
            0 => 0,
            1 => 25,
            2 => 50,
            3 => 75,
            4 => 100,
        ) as $x => $expectedAlpha) {
            $alpha = $image->getColorAt(new Point($x, 0))->getAlpha();
            $this->assertTrue(abs($alpha - $expectedAlpha) <= 2, "Checking pixel at x={$x} has an alpha near to {$expectedAlpha} (found: {$alpha})");
        }
    }

    public function imageAlphaLoadedProvider()
    {
        return array(
            array('grayscale-alpha.png'),
            array('palette.png'),
            array('truecolor-alpha.png'),
        );
    }

    /**
     * @dataProvider jpegSamplingFactorsProvider
     *
     * @param array $sampling
     * @param array $expected
     */
    public function testJpegSamplingFactors(array $sampling, array $expected)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_EXPORTWITHCUSTOMJPEGSAMPLINGFACTORS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg');

        $filename = $this->getTemporaryFilename(implode('-', $sampling) . '.jpg');
        $image->save($filename, array('jpeg_sampling_factors' => $sampling));
        $this->assertEquals($expected, $this->getSamplingFactors($image));
    }

    public function jpegSamplingFactorsProvider()
    {
        return array(
            array(array(1, 1, 1), array(1, 1, 1)),
            array(array(2, 1, 1), array(2, 1, 1)),
        );
    }

    public function pasteWithAlphaProvider()
    {
        return array(
            array(0),
            array(25),
            array(50),
            array(75),
            array(100),
        );
    }

    /**
     * @dataProvider pasteWithAlphaProvider
     *
     * @param int $alpha
     */
    public function testPasteWithAlpha($alpha)
    {
        $rgb = new RGB();
        $imagine = $this->getImagine();
        $whiteImage = $imagine->create(new Box(3, 3), $rgb->color('FFF'));
        $blackImage = $imagine->create(new Box(1, 1), $rgb->color('000'));
        $whiteImage->paste($blackImage, new Point(1, 1), $alpha);
        $finalColor = $whiteImage->getColorAt(new Point(1, 1));
        $grayLevel = (int) (255 * (100 - $alpha) / 100);
        $expectedColor = $rgb->color(array($grayLevel, $grayLevel, $grayLevel));
        $this->assertColorSimilar($expectedColor, $finalColor, '', 1.74);
    }

    /**
     * Pasting an image that has transparent areas with alpha < 100 must keep
     * those areas transparent: the opacity has to scale the existing per-pixel
     * alpha, not overwrite it. Regression test for the Imagick driver, where
     * setImageAlpha() used to flatten the alpha of every pixel and paint a
     * semi-opaque "black box" over the transparent surroundings.
     */
    public function testPasteWithAlphaPreservesTransparency()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $palette = new RGB();
        $imagine = $this->getImagine();

        // Destination: opaque blue.
        $destination = $imagine->create(new Box(20, 20), $palette->color(array(0, 0, 255)));

        // Source: a fully-transparent canvas with an opaque red square in the
        // middle, so the corners exercise the transparent-area code path.
        $source = $imagine->create(new Box(10, 10), $palette->color(array(255, 0, 0), 0));
        $source->draw()->rectangle(new Point(3, 3), new Point(6, 6), $palette->color(array(255, 0, 0)), true);

        try {
            $destination->paste($source, new Point(0, 0), 50);
        } catch (NotSupportedException $x) {
            // e.g. Gmagick, which does not support pasting with alpha.
            $this->markTestSkipped($x->getMessage());
        }

        // The transparent corner must leave the blue destination untouched
        // (the bug turned it into a ~50% black overlay, e.g. #000080).
        $corner = $destination->getColorAt(new Point(1, 1));
        $this->assertColorSimilar($palette->color(array(0, 0, 255)), $corner, 'transparent area was contaminated', 1.74);
        $this->assertSame(100, $corner->getAlpha());

        // The opaque centre is still blended over the destination (~50% red).
        $centre = $destination->getColorAt(new Point(4, 4));
        $this->assertColorSimilar($palette->color(array(128, 0, 128)), $centre, 'opaque area was not blended', 2);
    }

    /**
     * Companion to testPasteWithAlphaPreservesTransparency for the case where
     * the *destination* has transparency. Pasting an overlay at an alpha lower
     * than 100 over a transparent base must keep the base transparent: opacity
     * has to scale the overlay's per-pixel alpha and composite alpha-aware. The
     * GD driver used to route this through imagecopymerge(), which ignores the
     * source alpha and forces every touched destination pixel fully opaque,
     * washing a transparent base into an opaque block.
     */
    public function testPasteWithAlphaPreservesTransparentBase()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $palette = new RGB();
        $imagine = $this->getImagine();

        // Destination: a fully-transparent canvas.
        $destination = $imagine->create(new Box(20, 20), $palette->color(array(255, 255, 255), 0));

        // Overlay: an opaque green square pasted over the top-left corner.
        $overlay = $imagine->create(new Box(10, 10), $palette->color(array(0, 128, 0)));

        try {
            $destination->paste($overlay, new Point(0, 0), 40);
        } catch (NotSupportedException $x) {
            // e.g. Gmagick, which does not support pasting with alpha.
            $this->markTestSkipped($x->getMessage());
        }

        // The area the overlay does not cover stays fully transparent.
        $gap = $destination->getColorAt(new Point(15, 15));
        $this->assertSame(0, $gap->getAlpha(), 'area outside the overlay must stay transparent');

        // Under the overlay the base takes the overlay colour at ~40% opacity,
        // NOT a fully-opaque block. The bug produced alpha=100 here (and washed
        // the colour towards the base's stored RGB).
        $covered = $destination->getColorAt(new Point(5, 5));
        $this->assertColorSimilar($palette->color(array(0, 128, 0)), $covered, 'overlay colour was not preserved under the paste', 2, false);
        $coveredAlpha = $covered->getAlpha();
        $this->assertLessThan(100, $coveredAlpha, 'the transparent base was forced fully opaque (imagecopymerge ignores the source alpha)');
        $this->assertTrue(abs($coveredAlpha - 40) <= 2, 'overlay opacity should scale the alpha to ~40%, got ' . $coveredAlpha);
    }

    public function testPasteOutOfBoundaries()
    {
        $imagine = $this->getImagine();
        $palette = new RGB();
        $background = $imagine->create(new Box(10, 10), $palette->color('#ffffff'));
        $box = $imagine->create(new Box(10, 10), $palette->color('#000000'));

        $pasted = $background->copy()->paste($box, new PointSigned(-5, -5));
        $this->assertSame((string) $background->getSize(), (string) $pasted->getSize());
        $this->assertSame('#000000', (string) $pasted->getColorAt(new Point(0, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 9)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 9)));

        $pasted = $background->copy()->paste($box, new PointSigned(5, -5));
        $this->assertSame((string) $background->getSize(), (string) $pasted->getSize());
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 0)));
        $this->assertSame('#000000', (string) $pasted->getColorAt(new Point(9, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 9)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 9)));

        $pasted = $background->copy()->paste($box, new PointSigned(5, 5));
        $this->assertSame((string) $background->getSize(), (string) $pasted->getSize());
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 0)));
        $this->assertSame('#000000', (string) $pasted->getColorAt(new Point(9, 9)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 9)));

        $pasted = $background->copy()->paste($box, new PointSigned(-5, 5));
        $this->assertSame((string) $background->getSize(), (string) $pasted->getSize());
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(0, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 0)));
        $this->assertSame('#ffffff', (string) $pasted->getColorAt(new Point(9, 9)));
        $this->assertSame('#000000', (string) $pasted->getColorAt(new Point(0, 9)));
    }

    public function testPasteImageWithColorProfile()
    {
        $rgb = new RGB();
        $imagine = $this->getImagine();
        $color = $imagine->create(new Box(1, 1), $rgb->color('#c81e1e'))->getColorAt(new Point(0, 0));
        $pasteMe = $this->createAdobeRGBImage(new Box(2, 2), '#c81e1e');
        $storedColor = (string) $pasteMe->getColorAt(new Point(0, 0));
        $this->assertNotSame((string) $color, $storedColor);
        $image = $imagine->create(new Box(4, 4), $rgb->color('#fff'));
        $white = $image->getColorAt(new Point(0, 0));
        $image->paste($pasteMe, new Point(1, 1));
        // The pasted colors have been converted to sRGB
        $this->assertColorSimilar($color, $image->getColorAt(new Point(1, 1)), '', 3);
        $this->assertColorSimilar($white, $image->getColorAt(new Point(0, 0)), '', 1);
        $this->assertSame($storedColor, (string) $pasteMe->getColorAt(new Point(0, 0)));
    }

    public function testPasteImageOverImageWithColorProfile()
    {
        $rgb = new RGB();
        $pasteMe = $this->getImagine()->create(new Box(2, 2), $rgb->color('#c81e1e'));
        $color = (string) $pasteMe->getColorAt(new Point(0, 0));
        $convertedColor = $this->createAdobeRGBImage(new Box(1, 1), '#c81e1e')->getColorAt(new Point(0, 0));
        $this->assertNotSame($color, (string) $convertedColor);
        $image = $this->createAdobeRGBImage(new Box(4, 4), '#fff');
        $white = $image->getColorAt(new Point(0, 0));
        $image->paste($pasteMe, new Point(1, 1));
        // The pasted colors have been converted to Adobe RGB
        $this->assertColorSimilar($convertedColor, $image->getColorAt(new Point(1, 1)), '', 3);
        $this->assertColorSimilar($white, $image->getColorAt(new Point(0, 0)), '', 1);
        $this->assertSame($color, (string) $pasteMe->getColorAt(new Point(0, 0)));
    }

    public function testPasteImageWithColorProfileAndAlpha()
    {
        $rgb = new RGB();
        $imagine = $this->getImagine();
        $pasteMe = $this->createAdobeRGBImage(new Box(2, 2), '#c81e1e');
        $image = $imagine->create(new Box(4, 4), $rgb->color('#fff'));
        try {
            $image->paste($pasteMe, new Point(1, 1), 50);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        // Halfway between white and the pasted color converted to sRGB
        $this->assertColorSimilar($rgb->color('#e48f8f'), $image->getColorAt(new Point(1, 1)), '', 4);
    }

    public function imageCompressionQualityProvider()
    {
        try {
            $driverInfo = static::getDriverInfo();
            $driverInfo->checkVersionIsSupported();
        } catch (NotSupportedException $x) {
            return array();
        }

        $cases = array(
            array(Format::ID_JPEG, array('jpeg_quality' => 0), array('jpeg_quality' => 100)),
            array(Format::ID_PNG, array('png_compression_level' => 9), array('png_compression_level' => 0)),
            array(Format::ID_WEBP, array('webp_quality' => 0), array('webp_quality' => 100)),
            array(Format::ID_WEBP, array('webp_quality' => 0), array('webp_lossless' => true)),
            array(Format::ID_AVIF, array('avif_quality' => 0), array('avif_quality' => 100)),
            array(Format::ID_AVIF, array('avif_quality' => 0), array('avif_lossless' => true)),
            array(Format::ID_HEIC, array('heic_quality' => 0), array('heic_quality' => 100)),
            array(Format::ID_HEIC, array('heic_quality' => 0), array('heic_lossless' => true)),
            array(Format::ID_JXL, array('jxl_quality' => 0), array('jxl_quality' => 100)),
            array(Format::ID_JXL, array('jxl_quality' => 0), array('jxl_lossless' => true)),
        );

        return array_values(array_filter(
            $cases,
            function (array $case) use ($driverInfo) {
                return $driverInfo->isFormatSupported($case[0]);
            }
        ));
    }

    /**
     * @dataProvider imageCompressionQualityProvider
     *
     * @param string $format
     * @param array $smallSizeOptions
     * @param array $bigSizeOptions
     */
    public function testSaveCompressionQuality($format, array $smallSizeOptions, array $bigSizeOptions)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && $format === Format::ID_HEIC) {
            $this->markTestSkipped('Cannot test HEIC on Windows because of bug https://github.com/ImageMagick/ImageMagick/issues/1648');
        }

        $filenameSmall = $this->getTemporaryFilename('small.' . $format);
        $filenameBig = $this->getTemporaryFilename('big.' . $format);
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/xparent.gif');
        $image->copy()->save($filenameSmall, array('format' => $format) + $smallSizeOptions);
        $image->copy()->save($filenameBig, array('format' => $format) + $bigSizeOptions);
        $this->assertLessThan(filesize($filenameBig), filesize($filenameSmall));
    }

    public function testShouldFailOpeningAnInvalidImageFile()
    {
        $this->isGoingToThrowException('Imagine\Exception\RuntimeException');
        $this->getImagine()->open(__FILE__);
    }

    public function provideExensions()
    {
        return array(
            array('jpg', array('format' => 'jpg')),
            array('jpeg', array('format' => 'jpeg')),
            array('JPG', array('format' => 'JPG')),
            array('JPEG', array('format' => 'JPEG')),
        );
    }

    /**
     * @dataProvider provideExensions
     *
     * @doesNotPerformAssertions
     *
     * @param string $extension
     * @param array $options
     */
    public function testCanSaveExtension($extension, array $options = array())
    {
        $suffix = md5(serialize(func_get_args()));
        $extension = ltrim($extension, '.');
        if ($extension !== '') {
            $suffix .= '.' . $extension;
        }
        $filename = $this->getTemporaryFilename($suffix);
        $this->getImagine()->create(new Box(8, 8))->save($filename, $options);
    }

    public function provideSupportedFormats()
    {
        try {
            $driverInfo = static::getDriverInfo();
            $driverInfo->checkVersionIsSupported();
        } catch (NotSupportedException $x) {
            return array();
        }

        return array_map(
            function ($formatID) {
                return array($formatID);
            },
            $driverInfo->getSupportedFormats()->getAllIDs()
        );
    }

    /**
     * @dataProvider provideSupportedFormats
     *
     * @param string $format
     */
    public function testGetDoesNotReturnEmptyData($format)
    {
        $image = $this->getImagine()->create(new Box(8, 8));
        try {
            $data = $image->get($format);
        } catch (\Imagine\Exception\RuntimeException $x) {
            // The library may lack the encoder of the format: throwing an exception is fine
            $this->addToAssertionCount(1);

            return;
        }
        $this->assertPHPType('string', $data, 'get() should return a string');
        $this->assertNotSame('', $data);
    }

    /**
     * @dataProvider provideSupportedFormats
     *
     * @param string $format
     */
    public function testShowSupportedFormats($format)
    {
        $image = $this->getImagine()->create(new Box(8, 8));
        try {
            $image->get($format);
        } catch (\Imagine\Exception\RuntimeException $x) {
            $this->markTestSkipped("The library can't create images in {$format} format");
        }
        ob_start();
        try {
            // PHPUnit already sent some output, so header() emits a warning
            ErrorHandling::ignoring(E_WARNING, function () use ($image, $format) {
                $image->show($format);
            });
        } finally {
            $output = ob_get_clean();
        }
        $this->assertNotSame('', $output);
    }

    public function testShowUnsupportedFormat()
    {
        $image = $this->getImagine()->create(new Box(8, 8));
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $image->show('not-a-format');
    }

    public function provideSaveAndLoadFormats()
    {
        return array(
            array(Format::ID_TIFF, 'tiff'),
            array(Format::ID_TIFF, 'tif'),
            array(Format::ID_JP2, 'jp2'),
        );
    }

    /**
     * @dataProvider provideSaveAndLoadFormats
     *
     * @param string $formatID
     * @param string $format
     */
    public function testSaveAndLoad($formatID, $format)
    {
        if (!$this->getDriverInfo()->isFormatSupported($formatID)) {
            $this->markTestSkipped("The {$formatID} format is not supported");
        }
        $palette = new RGB();
        $imagine = $this->getImagine();
        $color = $palette->color('c81e1e', 50);
        $image = $imagine->create(new Box(40, 20), $color);

        $filename = $this->getTemporaryFilename('.' . $format);
        $image->save($filename);
        foreach (array('get' => $imagine->load($image->get($format)), 'save' => $imagine->open($filename)) as $method => $loaded) {
            $this->assertSame('40x20 px', (string) $loaded->getSize(), $method);
            $this->assertColorSimilar($color, $loaded->getColorAt(new Point(5, 5)), $method, 2);
        }
    }

    public function testSavePdf()
    {
        if (!$this->getDriverInfo()->isFormatSupported(Format::ID_PDF)) {
            $this->markTestSkipped('The PDF format is not supported');
        }
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(16, 16), $palette->color('1e64c8'));
        $filename = $this->getTemporaryFilename('.pdf');
        $image->save($filename);
        $this->assertStringStartsWith('%PDF-', file_get_contents($filename));
        $this->assertStringStartsWith('%PDF-', $image->get(Format::ID_PDF));
    }

    public function testLoadXbm()
    {
        if (!$this->getDriverInfo()->isFormatSupported(Format::ID_XBM)) {
            $this->markTestSkipped('The XBM format is not supported');
        }
        $palette = new RGB();
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(20, 10), $palette->color('000'));
        $image->draw()->rectangle(new Point(10, 0), new Point(19, 9), $palette->color('fff'), true);

        $xbm = $image->get('xbm');
        $filename = $this->getTemporaryFilename('.xbm');
        file_put_contents($filename, $xbm);
        foreach (array('load' => $imagine->load($xbm), 'open' => $imagine->open($filename)) as $method => $loaded) {
            $this->assertSame('20x10 px', (string) $loaded->getSize(), $method);
            $this->assertColorSimilar($palette->color('000'), $loaded->getColorAt(new Point(5, 5)), $method, 0, false);
            $this->assertColorSimilar($palette->color('fff'), $loaded->getColorAt(new Point(15, 5)), $method, 0, false);
        }
    }

    public function testConvertingAnimgifToJpeg()
    {
        $inputImageBytes = file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/anima3.gif');
        $imagine = $this->getImagine();
        $image = $imagine->load($inputImageBytes);
        $outputImageBytes = $image->get('jpg');
        // SOI marker: \xFF \xD8
        // JFIF-APP0 marker: \xFF \xE0 <length - 2 bytes> 'JFIF'
        $relevantOutputImageBytes = substr($outputImageBytes, 0, 2 + 2 + 2 + strlen('JFIF'));
        $this->assertTrue((bool) preg_match("/^\xFF\xD8\XFF\xE0..JFIF$/", $relevantOutputImageBytes), 'Exported image is not in JPEG format');
    }

    public function provideAlphaChannelOptionsOmittingAlphaOfOpaqueImages()
    {
        return array(
            array(ImageInterface::ALPHACHANNEL_AUTO),
            array(ImageInterface::ALPHACHANNEL_NEVER),
        );
    }

    /**
     * @dataProvider provideAlphaChannelOptionsOmittingAlphaOfOpaqueImages
     *
     * @param string $alphaChannel
     */
    public function testAlphaChannelOptionOnOpaqueImage($alphaChannel)
    {
        $imagine = $this->getImagine();
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg';
        $options = array('alpha_channel' => $alphaChannel);
        $image = $imagine->open($source);

        $filename = $this->getTemporaryFilename($alphaChannel . '.png');
        $image->save($filename, $options);
        $this->assertFalse(self::pngHasAlphaChannel(file_get_contents($filename)), 'save() wrote the alpha channel');
        $point = new Point(350, 180);
        $this->assertColorSimilar($image->getColorAt($point), $imagine->open($filename)->getColorAt($point), '', 2);

        $this->assertFalse(self::pngHasAlphaChannel($image->get('png', $options)), 'get() wrote the alpha channel');

        // The option must not leave traces in the image once it has been written
        $this->assertSame(
            self::pngHasAlphaChannel($imagine->open($source)->get('png')),
            self::pngHasAlphaChannel($image->get('png'))
        );

        // After a resize the GD driver flags a color as transparent: it must not end up in the file
        $png = $image->copy()->resize(new Box(70, 36))->get('png', $options);
        $this->assertFalse(self::pngHasAlphaChannel($png));
        $this->assertFalse(self::pngHasChunk($png, 'tRNS'));
    }

    public function testAlphaChannelAutoOnTransparentImage()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $transparentPoint = new Point(0, 0);
        $alpha = $image->getColorAt($transparentPoint)->getAlpha();
        $this->assertLessThan(100, $alpha);

        $png = $image->get('png', array('alpha_channel' => ImageInterface::ALPHACHANNEL_AUTO));
        $this->assertSame(self::pngHasAlphaChannel($image->get('png')), self::pngHasAlphaChannel($png));
        $this->assertSame($alpha, $imagine->load($png)->getColorAt($transparentPoint)->getAlpha());
    }

    public function testAlphaChannelNeverOnTransparentImage()
    {
        $palette = new RGB();
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $transparentPoint = new Point(0, 0);
        $alpha = $image->getColorAt($transparentPoint)->getAlpha();
        $this->assertLessThan(100, $alpha);
        $options = array('alpha_channel' => ImageInterface::ALPHACHANNEL_NEVER, 'webp_lossless' => true);

        $png = $image->get('png', $options);
        $this->assertFalse(self::pngHasAlphaChannel($png));
        $this->assertFalse(self::pngHasChunk($png, 'tRNS'));

        $formats = array('png');
        if ($this->getDriverInfo()->getSupportedFormats()->find('webp') !== null) {
            $formats[] = 'webp';
        }
        foreach ($formats as $format) {
            $color = $imagine->load($image->get($format, $options))->getColorAt($transparentPoint);
            $this->assertColorSimilar($palette->color('fff'), $color, "Format: {$format}", 2, false);
            $this->assertSame(100, $color->getAlpha(), "Format: {$format}");
        }

        // The image itself must not be changed
        $this->assertSame($alpha, $image->getColorAt($transparentPoint)->getAlpha());
        $this->assertTrue(self::pngHasAlphaChannel($image->get('png')));
    }

    public function testAlphaChannelOptionWithInvalidValue()
    {
        $image = $this->getImagine()->create(new Box(8, 8));
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $image->get('png', array('alpha_channel' => 'invalid'));
    }

    public function provideFormatsWithPalette()
    {
        try {
            $driverInfo = static::getDriverInfo();
            $driverInfo->checkVersionIsSupported();
        } catch (NotSupportedException $x) {
            return array();
        }

        return array_values(array_filter(
            array(array(Format::ID_PNG), array(Format::ID_GIF), array(Format::ID_BMP)),
            function (array $case) use ($driverInfo) {
                return $driverInfo->isFormatSupported($case[0]);
            }
        ));
    }

    /**
     * @dataProvider provideFormatsWithPalette
     *
     * @param string $format
     */
    public function testMaxColors($format)
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg')->resize(new Box(60, 40));
        $pixels = self::samplePixels($image);
        $options = array('max_colors' => 16);

        $colorTableSizes = self::getColorTableSizes($image->copy()->get($format));
        $this->assertTrue($colorTableSizes === array() || max($colorTableSizes) > 16, 'The image should have more colors without the option');

        $data = $image->get($format, $options);
        $this->assertColorsReduced(16, $data, 'get() did not reduce the colors');
        $this->assertSame('60x40 px', (string) $imagine->load($data)->getSize());

        $filename = $this->getTemporaryFilename('.' . $format);
        $image->save($filename, $options);
        $this->assertColorsReduced(16, file_get_contents($filename), 'save() did not reduce the colors');

        // The image itself must not be changed
        $this->assertSame($pixels, self::samplePixels($image));
    }

    /**
     * @dataProvider provideFormatsWithPalette
     *
     * @param string $format
     */
    public function testMaxColorsKeepsTheColorsOfImagesWithFewColors($format)
    {
        $palette = new RGB();
        $imagine = $this->getImagine();
        $colors = array($palette->color('c81e1e'), $palette->color('1e64c8'), $palette->color('f0f0f0'));
        $image = $imagine->create(new Box(30, 10), $colors[0]);
        $image->draw()->rectangle(new Point(10, 0), new Point(19, 9), $colors[1], true);
        $image->draw()->rectangle(new Point(20, 0), new Point(29, 9), $colors[2], true);

        $data = $image->get($format, array('max_colors' => 16));
        $this->assertColorsReduced(16, $data);
        $reloaded = $imagine->load($data);
        foreach ($colors as $index => $color) {
            $this->assertColorSimilar($color, $reloaded->getColorAt(new Point(5 + 10 * $index, 5)), "Color #{$index}", 1);
        }
    }

    public function testMaxColorsIsIgnoredByFormatsWithoutPalette()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/large.jpg')->resize(new Box(60, 40));

        $this->assertSame($image->copy()->get('jpeg'), $image->copy()->get('jpeg', array('max_colors' => 16)));
    }

    public function provideInvalidMaxColors()
    {
        return array(
            array(1),
            array(257),
            array(16.5),
            array('many'),
        );
    }

    /**
     * @dataProvider provideInvalidMaxColors
     *
     * @param mixed $maxColors
     */
    public function testMaxColorsWithInvalidValue($maxColors)
    {
        $image = $this->getImagine()->create(new Box(8, 8));
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException');
        $image->get('jpeg', array('max_colors' => $maxColors));
    }

    public function testMaxColorsOnTransparentImage()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $transparentPoint = new Point(0, 0);
        $alpha = $image->getColorAt($transparentPoint)->getAlpha();
        $this->assertLessThan(100, $alpha);

        $opaquePoint = new Point(12, 24);
        $this->assertSame(100, $image->getColorAt($opaquePoint)->getAlpha());

        foreach (array(16, 4) as $maxColors) {
            $png = $image->get('png', array('max_colors' => $maxColors));
            $this->assertColorsReduced($maxColors, $png, "Colors: {$maxColors}");
            $reloaded = $imagine->load($png);
            $this->assertSame($alpha, $reloaded->getColorAt($transparentPoint)->getAlpha(), "Colors: {$maxColors}");
            $this->assertGreaterThan(90, $reloaded->getColorAt($opaquePoint)->getAlpha(), "Colors: {$maxColors}");
        }
    }

    public function testMaxColorsOnTransparentImageWithoutAlphaChannel()
    {
        $palette = new RGB();
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $transparentPoint = new Point(0, 0);
        $this->assertLessThan(100, $image->getColorAt($transparentPoint)->getAlpha());

        foreach ($this->provideFormatsWithPalette() as $case) {
            $data = $image->get($case[0], array('max_colors' => 16, 'alpha_channel' => ImageInterface::ALPHACHANNEL_NEVER));
            $this->assertColorsReduced(16, $data, "Format: {$case[0]}");
            $color = $imagine->load($data)->getColorAt($transparentPoint);
            $this->assertColorSimilar($palette->color('fff'), $color, "Format: {$case[0]}", 8, false);
            $this->assertSame(100, $color->getAlpha(), "Format: {$case[0]}");
        }
    }

    public function testMaxColorsOnAnimation()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getMultiLayeredImage();
        $numberOfFrames = count($image->layers());
        $this->assertGreaterThan(1, $numberOfFrames);

        $gif = $image->get('gif', array('animated' => true, 'max_colors' => 16));
        $this->assertColorsReduced(16, $gif);
        $this->assertCount($numberOfFrames, $this->getImagine()->load($gif)->layers());
    }

    /**
     * @param int $maxColors
     * @param string $data the contents of a PNG, GIF or BMP file
     * @param string $message
     */
    protected function assertColorsReduced($maxColors, $data, $message = '')
    {
        $colorTableSizes = self::getColorTableSizes($data);
        $this->assertNotSame(array(), $colorTableSizes, $message);
        $this->assertLessThanOrEqual($maxColors, max($colorTableSizes), $message);
    }

    /**
     * @param string $data the contents of a PNG, GIF or BMP file
     *
     * @return int[] the number of colors of every palette of the file (GIF files may have more than one of them)
     */
    private static function getColorTableSizes($data)
    {
        if (strpos($data, "\x89PNG") === 0) {
            $size = strlen($data);
            for ($offset = 8; $offset + 8 <= $size; $offset += 12 + $header['length']) {
                $header = unpack('Nlength/a4type', substr($data, $offset, 8));
                if ($header['type'] === 'PLTE') {
                    // Color type field of the IHDR chunk: 3 for images that use the palette
                    return ord($data[25]) === 3 ? array((int) ($header['length'] / 3)) : array();
                }
            }

            return array();
        }
        if (strpos($data, 'BM') === 0) {
            $header = unpack('vbitsPerPixel/Vcompression/VimageSize/VxResolution/VyResolution/VcolorsUsed', substr($data, 28, 22));
            if ($header['bitsPerPixel'] > 8) {
                return array();
            }

            return array($header['colorsUsed'] === 0 ? 1 << $header['bitsPerPixel'] : $header['colorsUsed']);
        }
        if (strpos($data, 'GIF8') !== 0) {
            throw new \RuntimeException('Unrecognized file format');
        }
        $result = array();
        $flags = ord($data[10]);
        $offset = 13;
        if ($flags & 0x80) {
            $result[] = 2 << ($flags & 7);
            $offset += 3 * (2 << ($flags & 7));
        }
        $size = strlen($data);
        while ($offset < $size) {
            switch ($data[$offset]) {
                case ',':
                    $flags = ord($data[$offset + 9]);
                    $offset += 10;
                    if ($flags & 0x80) {
                        $result[] = 2 << ($flags & 7);
                        $offset += 3 * (2 << ($flags & 7));
                    }
                    // LZW minimum code size
                    $offset++;
                    break;
                case '!':
                    $offset += 2;
                    break;
                default:
                    return $result;
            }
            // Data sub-blocks
            while ($offset < $size && ($length = ord($data[$offset])) !== 0) {
                $offset += 1 + $length;
            }
            $offset++;
        }

        return $result;
    }

    /**
     * @param string $png the contents of a PNG file
     *
     * @return bool
     */
    private static function pngHasAlphaChannel($png)
    {
        // Color type field of the IHDR chunk: bit 2 is set when there's an alpha channel
        return (ord($png[25]) & 4) !== 0;
    }

    /**
     * @param string $png the contents of a PNG file
     * @param string $type
     *
     * @return bool
     */
    private static function pngHasChunk($png, $type)
    {
        $size = strlen($png);
        for ($offset = 8; $offset + 8 <= $size; $offset += 12 + $header['length']) {
            $header = unpack('Nlength/a4type', substr($png, $offset, 8));
            if ($header['type'] === $type) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param \Imagine\Image\ImageInterface $image
     *
     * @return string[] the size of the image, followed by the colors of some of its pixels
     */
    private static function samplePixels(ImageInterface $image)
    {
        $size = $image->getSize();
        $result = array((string) $size);
        for ($y = 0; $y < $size->getHeight(); $y += 3) {
            for ($x = 0; $x < $size->getWidth(); $x += 3) {
                $result[] = (string) $image->getColorAt(new Point($x, $y));
            }
        }

        return $result;
    }

    private function getMonoLayeredImage()
    {
        return $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
    }

    private function getMultiLayeredImage()
    {
        return $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/cat.gif');
    }

    private function getInconsistentMultiLayeredImage()
    {
        return $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
    }

    /**
     * Create an image with the Adobe RGB color profile: the stored pixel values are not the ones of the sRGB color.
     *
     * @param \Imagine\Image\Box $size
     * @param string $color the sRGB color to fill the image with
     *
     * @return \Imagine\Image\ImageInterface
     */
    private function createAdobeRGBImage(Box $size, $color)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_COLORPROFILES);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $rgb = new RGB();
        $image = $this->getImagine()->create($size, $rgb->color($color));
        $image->profile($rgb->profile());
        $image->profile(Profile::fromPath(IMAGINE_TEST_SRCFOLDER . '/resources/Adobe/RGB/AdobeRGB1998.icc'));

        return $image;
    }
}
