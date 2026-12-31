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

use Imagine\Driver\InfoProvider;
use Imagine\Image\Box;
use Imagine\Image\Format;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Test\ImagineTestCase;

abstract class AbstractImagineTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @return \Imagine\Image\ImagineInterface
     */
    abstract protected function getImagine();

    public function testShouldCreateEmptyImage()
    {
        $factory = $this->getImagine();
        $image = $factory->create(new Box(50, 50));
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(50, $size->getWidth());
        $this->assertEquals(50, $size->getHeight());
    }

    public function testShouldOpenAnImage()
    {
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        $factory = $this->getImagine();
        $image = $factory->open($source);
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(364, $size->getWidth());
        $this->assertEquals(126, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldOpenAWebPImage()
    {
        if (!$this->getDriverInfo()->isFormatReadable(Format::ID_WEBP)) {
            $this->markTestSkipped("This driver can't open WEBP images");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/webp-image.webp';
        $factory = $this->getImagine();
        $image = $factory->open($source);
        $size = $image->getSize();
        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(100, $size->getWidth());
        $this->assertEquals(100, $size->getHeight());
        $metadata = $image->metadata();
        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldOpenAAvifImage()
    {
        if (!$this->getDriverInfo()->isFormatReadable(Format::ID_AVIF)) {
            $this->markTestSkipped("This driver can't open AVIF images");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/avif-image.avif';
        $factory = $this->getImagine();
        $image = $factory->open($source);
        $size = $image->getSize();
        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(100, $size->getWidth());
        $this->assertEquals(100, $size->getHeight());
        $metadata = $image->metadata();
        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldOpenAHeicImage()
    {
        if (!$this->getDriverInfo()->isFormatReadable(Format::ID_HEIC)) {
            $this->markTestSkipped("This driver can't open HEIC images");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/heic-image.heic';
        $factory = $this->getImagine();
        $image = $factory->open($source);
        $size = $image->getSize();
        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(100, $size->getWidth());
        $this->assertEquals(100, $size->getHeight());
        $metadata = $image->metadata();
        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldOpenAJxlImage()
    {
        if (!$this->getDriverInfo()->isFormatReadable(Format::ID_JXL)) {
            $this->markTestSkipped("This driver can't open JXL images");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/jxl-image.jxl';
        $factory = $this->getImagine();
        $image = $factory->open($source);
        $size = $image->getSize();
        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(100, $size->getWidth());
        $this->assertEquals(100, $size->getHeight());
        $metadata = $image->metadata();
        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    /**
     * @param string $formatID
     *
     * @return bool
     */
    protected function canReadAlphaChannel($formatID)
    {
        return true;
    }

    public static function provideTransparentCornerFixtures()
    {
        return [
            [Format::ID_TIFF, 'tiff-image.tiff'],
            [Format::ID_JP2, 'jp2-image.jp2'],
        ];
    }

    /**
     * @dataProvider provideTransparentCornerFixtures
     *
     * @param string $formatID
     * @param string $filename
     */
    public function testShouldOpenATransparentCornerImage($formatID, $filename)
    {
        if (!$this->getDriverInfo()->isFormatReadable($formatID)) {
            $this->markTestSkipped("This driver can't open {$formatID} images");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/' . $filename;
        $imagine = $this->getImagine();
        $palette = new RGB();
        $canReadAlphaChannel = $this->canReadAlphaChannel($formatID);
        foreach (['open' => $imagine->open($source), 'load' => $imagine->load(file_get_contents($source))] as $method => $image) {
            $this->assertSame('16x16 px', (string) $image->getSize(), $method);
            if ($canReadAlphaChannel) {
                $this->assertSame(0, $image->getColorAt(new Point(3, 3))->getAlpha(), $method);
            }
            $this->assertColorSimilar($palette->color('1e64c8'), $image->getColorAt(new Point(12, 12)), $method, 0, $canReadAlphaChannel);
            $this->assertStringStartsWith("\x89PNG", $image->get(Format::ID_PNG), $method);
        }
        $metadata = $imagine->open($source)->metadata();
        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldOpenAPdfFile()
    {
        if (!$this->getDriverInfo()->isFormatReadable(Format::ID_PDF)) {
            $this->markTestSkipped("This driver can't handle PDF files");
        }
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/pdf-image.pdf';
        $imagine = $this->getImagine();
        $images = ['open' => $imagine->open($source), 'load' => $imagine->load(file_get_contents($source))];
        $palette = new RGB();
        foreach ($images as $method => $image) {
            $this->assertSame('16x16 px', (string) $image->getSize(), $method);
            $layers = $image->layers();
            $this->assertCount(2, $layers, $method);
            $this->assertSame('16x16 px', (string) $layers[0]->getSize(), $method);
            $this->assertColorSimilar($palette->color('1e64c8'), $layers[0]->getColorAt(new Point(8, 8)), $method, 2);
            $this->assertSame('20x10 px', (string) $layers[1]->getSize(), $method);
            $this->assertColorSimilar($palette->color('c81e1e'), $layers[1]->getColorAt(new Point(10, 5)), $method, 2);
        }
    }

    public static function provideFormatFixtures()
    {
        return [
            [Format::ID_AVIF, 'avif-image.avif'],
            [Format::ID_HEIC, 'heic-image.heic'],
            [Format::ID_JP2, 'jp2-image.jp2'],
            [Format::ID_JXL, 'jxl-image.jxl'],
            [Format::ID_PDF, 'pdf-image.pdf'],
            [Format::ID_TIFF, 'tiff-image.tiff'],
            [Format::ID_WEBP, 'webp-image.webp'],
        ];
    }

    /**
     * @dataProvider provideFormatFixtures
     *
     * @param string $formatID
     * @param string $filename
     */
    public function testOnlyReadableFormatsCanBeOpened($formatID, $filename)
    {
        if (!$this->getDriverInfo()->isFormatReadable($formatID)) {
            $this->isGoingToThrowException(\Imagine\Exception\RuntimeException::class);
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/' . $filename);
        $this->assertGreaterThan(0, $image->getSize()->getWidth());
    }

    public function testShouldOpenAnSplFileResource()
    {
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        $resource = new \SplFileInfo($source);
        $factory = $this->getImagine();
        $image = $factory->open($resource);
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(364, $size->getWidth());
        $this->assertEquals(126, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldFailOnUnknownImage()
    {
        $invalidResource = __DIR__ . '/path/that/does/not/exist';

        $this->isGoingToThrowException(\Imagine\Exception\NotFoundException::class, sprintf('File %s does not exist.', $invalidResource));
        $this->getImagine()->open($invalidResource);
    }

    public function testShouldFailOnInvalidImage()
    {
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/invalid-image.jpg';

        $this->isGoingToThrowException(\Imagine\Exception\RuntimeException::class, sprintf('Unable to open image %s', $source));
        $this->getImagine()->open($source);
    }

    public function testShouldOpenAnHttpImage()
    {
        $factory = $this->getImagine();
        $image = $factory->open(self::getTestWebserverUrl(self::HTTP_IMAGE_PATH));
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(280, $size->getWidth());
        $this->assertEquals(140, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals(self::getTestWebserverUrl(self::HTTP_IMAGE_PATH), $metadata['uri']);
        $this->assertArrayNotHasKey('filepath', $metadata);
    }

    public function testCheckPathWithObjects()
    {
        $imagine = $this->getImagine();
        $method = new \ReflectionMethod($imagine, 'checkPath');
        if (PHP_VERSION_ID < 80100) {
            $method->setAccessible(true);
        }
        $this->assertSame(__FILE__, $method->invoke($imagine, new \SplFileInfo(__FILE__)));
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class, 'which does not implement the __toString method');
        $method->invoke($imagine, new \stdClass());
    }

    public function testShouldCreateImageFromString()
    {
        $factory = $this->getImagine();
        $image = $factory->load(file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/google.png'));
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(364, $size->getWidth());
        $this->assertEquals(126, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertArrayNotHasKey('uri', $metadata);
        $this->assertArrayNotHasKey('filepath', $metadata);
    }

    public function testShouldCreateImageFromStreamWithMetadata()
    {
        $source = self::getTestWebserverUrl('/fixtures/exifOrientation/90.jpg');
        $resource = fopen($source, 'r');
        $this->assertTrue($resource !== false);

        $factory = $this->getImagine();
        $image = $factory->read($resource);
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(50, $size->getWidth());
        $this->assertEquals(50, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
        $this->assertEquals(6, $metadata['ifd0.Orientation']);
    }

    public function testShouldCreateImageFromResource()
    {
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/google.png';
        $factory = $this->getImagine();
        $resource = fopen($source, 'r');
        $image = $factory->read($resource);
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(364, $size->getWidth());
        $this->assertEquals(126, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals($source, $metadata['uri']);
        $this->assertEquals(realpath($source), $metadata['filepath']);
    }

    public function testShouldCreateImageFromHttpResource()
    {
        $factory = $this->getImagine();
        $resource = fopen(self::getTestWebserverUrl(self::HTTP_IMAGE_PATH), 'r');
        $image = $factory->read($resource);
        $size = $image->getSize();

        $this->assertInstanceOf(\Imagine\Image\ImageInterface::class, $image);
        $this->assertEquals(280, $size->getWidth());
        $this->assertEquals(140, $size->getHeight());

        $metadata = $image->metadata();

        $this->assertEquals(self::getTestWebserverUrl(self::HTTP_IMAGE_PATH), $metadata['uri']);
        $this->assertArrayNotHasKey('filepath', $metadata);
    }

    public function testCreateAlphaPrecision()
    {
        $imagine = $this->getImagine();
        $palette = new RGB();
        $image = $imagine->create(new Box(1, 1), $palette->color('#f00', 17));
        $actualColor = $image->getColorAt(new Point(0, 0));
        $this->assertEquals(17, $actualColor->getAlpha());
    }
}
