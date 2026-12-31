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
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Test\ImagineTestCase;

abstract class AbstractLayersTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @return \Imagine\Image\ImagineInterface
     */
    abstract protected function getImagine();

    /**
     * @param string|null $path
     *
     * @return \Imagine\Image\ImageInterface
     */
    abstract protected function getImage($path = null);

    abstract protected function assertLayersEquals(ImageInterface $expected, ImageInterface $actual);

    public function testImagesShouldBeTheOnesOfTheDriver()
    {
        $layers = $this->getImagine()->create(new Box(1, 1))->layers();
        $classFactory = $this->getMockBuilder(\Imagine\Factory\ClassFactoryInterface::class)->getMock();
        $classFactory
            ->expects($this->any())
            ->method('createImage')
            ->will($this->returnValue($this->getMockBuilder(ImageInterface::class)->getMock()))
        ;
        $layers->setClassFactory($classFactory);
        $this->isGoingToThrowException(\Imagine\Exception\RuntimeException::class);
        $layers->get(0);
    }

    public function testMerge()
    {
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(20, 20), $palette->color('#FFFFFF'));
        foreach ($image->layers() as $layer) {
            $layer
                ->draw()
                ->polygon([new Point(0, 0), new Point(0, 20), new Point(20, 20), new Point(20, 0)], $palette->color('#FF0000'), true);
        }
        $image->layers()->merge();

        $this->assertEquals('#ff0000', (string) $image->getColorAt(new Point(5, 5)));
    }

    public function testLayerArrayAccess()
    {
        $firstImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $secondImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/yellow.gif');
        $thirdImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/blue.gif');

        $layers = $firstImage->layers();

        $this->assertCount(1, $layers);

        $layers[] = $secondImage;

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers[0]);
        $this->assertLayersEquals($secondImage, $layers[1]);

        $layers[1] = $thirdImage;

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers[0]);
        $this->assertLayersEquals($thirdImage, $layers[1]);

        $layers[] = $secondImage;

        $this->assertCount(3, $layers);
        $this->assertLayersEquals($firstImage, $layers[0]);
        $this->assertLayersEquals($thirdImage, $layers[1]);
        $this->assertLayersEquals($secondImage, $layers[2]);

        $this->assertTrue(isset($layers[2]));
        $this->assertTrue(isset($layers[1]));
        $this->assertTrue(isset($layers[0]));

        unset($layers[1]);

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers[0]);
        $this->assertLayersEquals($secondImage, $layers[1]);

        $this->assertFalse(isset($layers[2]));
        $this->assertTrue(isset($layers[1]));
        $this->assertTrue(isset($layers[0]));
    }

    public function testLayerAddGetSetRemove()
    {
        $firstImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $secondImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/yellow.gif');
        $thirdImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/blue.gif');

        $layers = $firstImage->layers();

        $this->assertCount(1, $layers);

        $layers->add($secondImage);

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers->get(0));
        $this->assertLayersEquals($secondImage, $layers->get(1));

        $layers->set(1, $thirdImage);

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers->get(0));
        $this->assertLayersEquals($thirdImage, $layers->get(1));

        $layers->add($secondImage);

        $this->assertCount(3, $layers);
        $this->assertLayersEquals($firstImage, $layers->get(0));
        $this->assertLayersEquals($thirdImage, $layers->get(1));
        $this->assertLayersEquals($secondImage, $layers->get(2));

        $this->assertTrue($layers->has(2));
        $this->assertTrue($layers->has(1));
        $this->assertTrue($layers->has(0));

        $layers->remove(1);

        $this->assertCount(2, $layers);
        $this->assertLayersEquals($firstImage, $layers->get(0));
        $this->assertLayersEquals($secondImage, $layers->get(1));

        $this->assertFalse($layers->has(2));
        $this->assertTrue($layers->has(1));
        $this->assertTrue($layers->has(0));
    }

    /**
     * @dataProvider provideInvalidArguments
     *
     * @param mixed $offset
     */
    public function testLayerArrayAccessInvalidArgumentExceptions($offset)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $firstImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $secondImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');

        $layers = $firstImage->layers();
        $this->assertInstanceOf(\Imagine\Image\LayersInterface::class, $layers);

        $layers[$offset] = $secondImage;
    }

    /**
     * @dataProvider provideOutOfBoundsArguments
     *
     * @param mixed $offset
     */
    public function testLayerArrayAccessOutOfBoundsExceptions($offset)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $this->isGoingToThrowException(\Imagine\Exception\OutOfBoundsException::class);
        $firstImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $secondImage = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');

        $layers = $firstImage->layers();
        $this->assertInstanceOf(\Imagine\Image\LayersInterface::class, $layers);

        $layers[$offset] = $secondImage;
    }

    public function testCoalesceAnimatedImage()
    {
        try {
            $this->getDriverInfo()->requireFeature([Info::FEATURE_MULTIPLELAYERS, Info::FEATURE_COALESCELAYERS]);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $layers = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif')->layers();
        $this->assertCount(3, $layers);
        // The second frame only contains the area that changes
        $this->assertSame('178x224 px', (string) $layers[1]->getSize());
        $this->assertSame('#9e2223', (string) $layers[1]->getColorAt(new Point(97, 135)));

        $this->assertSame($layers, $layers->coalesce());

        $this->assertCount(3, $layers);
        foreach ($layers as $layer) {
            $this->assertSame('283x290 px', (string) $layer->getSize());
            // This pixel is outside the area of the second and third frames: it comes from the first one
            $this->assertSame('#526b4e', (string) $layer->getColorAt(new Point(60, 150)));
        }
        $this->assertSame('#9e2223', (string) $layers[1]->getColorAt(new Point(200, 200)));
    }

    public function testCoalesceSingleImage()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_COALESCELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $layers = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/google.png')->layers();

        $this->assertSame($layers, $layers->coalesce());
        $this->assertCount(1, $layers);
        $this->assertSame('364x126 px', (string) $layers[0]->getSize());
    }

    public function testSaveAnimationWithModifiedFrames()
    {
        try {
            $this->getDriverInfo()->requireFeature([Info::FEATURE_MULTIPLELAYERS, Info::FEATURE_COALESCELAYERS]);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $imagine = $this->getImagine();
        $source = IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif';
        $filename = $this->getTemporaryFilename('.gif');

        $imagine->open($source)->save($filename, ['animated' => true]);
        $this->assertCount(3, $imagine->open($filename)->layers());

        $image = $imagine->open($source);
        $image->layers()->coalesce();
        foreach ($image->layers() as $frame) {
            $frame->resize(new Box(121, 124));
        }
        $image->save($filename, ['animated' => true]);
        $saved = [$imagine->open($filename), $imagine->load($image->get('gif', ['animated' => true]))];
        foreach ($saved as $animation) {
            $this->assertCount(3, $animation->layers());
            foreach ($animation->layers() as $frame) {
                $this->assertSame('121x124 px', (string) $frame->getSize());
            }
        }
    }

    public function testAnimateEmpty()
    {
        try {
            $this->getDriverInfo()->requireFeature([Info::FEATURE_MULTIPLELAYERS, Info::FEATURE_ADDLAYERSTOEMPTYIMAGE]);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImage();
        $layers = $image->layers();
        $this->assertInstanceOf(\Imagine\Image\LayersInterface::class, $layers);

        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/yellow.gif');
        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/blue.gif');

        $target = $this->getTemporaryFilename('.gif');

        $image->save($target, [
            'animated' => true,
        ]);
    }

    /**
     * @dataProvider provideAnimationParameters
     *
     * @param mixed $delay
     * @param mixed $loops
     */
    public function testAnimateWithParameters($delay, $loops)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $layers = $image->layers();
        $this->assertInstanceOf(\Imagine\Image\LayersInterface::class, $layers);

        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/yellow.gif');
        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/blue.gif');

        $target = $this->getTemporaryFilename("delay={$delay}-loops={$loops}.gif");

        $image->save($target, [
            'animated' => true,
            'animated.delay' => $delay,
            'animated.loops' => $loops,
        ]);
    }

    public static function provideAnimationParameters()
    {
        return [
            [0, 0],
            [500, 0],
            [0, 10],
            [5000, 10],
        ];
    }

    /**
     * @dataProvider provideAnimationLoops
     *
     * @param int|null $loops
     * @param int|null $expectedRepetitions
     */
    public function testAnimationLoopsStoredInGif($loops, $expectedRepetitions)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $options = ['animated' => true];
        if ($loops !== null) {
            $options['animated.loops'] = $loops;
        }
        $filename = $this->getTemporaryFilename('.gif');
        $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif')->save($filename, $options);
        $saved = file_get_contents($filename);
        $this->assertSame($expectedRepetitions, self::getRepetitionsStoredInGif($saved));
        $this->assertCount(3, $this->getImagine()->load($saved)->layers());

        $data = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif')->get('gif', $options);
        $this->assertSame($expectedRepetitions, self::getRepetitionsStoredInGif($data));
    }

    public static function provideAnimationLoops()
    {
        // A GIF file contains the number of repetitions after the first time the animation is played (0 means infinite)
        return [
            [null, 0],
            [0, 0],
            [1, null],
            [2, 1],
            [3, 2],
            [10, 9],
        ];
    }

    /**
     * @dataProvider provideExtensionsOfFormatsThatCantBeAnimated
     *
     * @param string $extension
     */
    public function testAnimatedOptionIsRefusedForFormatsThatCantBeAnimated($extension)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        $filename = $this->getTemporaryFilename('.' . $extension);
        // The libraries would save only the first frame, or one file for every frame
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $image->save($filename, ['animated' => true]);
    }

    public static function provideExtensionsOfFormatsThatCantBeAnimated()
    {
        return [
            ['png'],
            ['PNG'],
            ['jpg'],
            ['jpeg'],
            ['bmp'],
        ];
    }

    /**
     * @dataProvider provideExtensionsOfAnimatedGifs
     *
     * @param string $suffix
     */
    public function testAnimatedOptionCreatesGif($suffix)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $filename = $this->getTemporaryFilename($suffix);
        $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif')->save($filename, ['animated' => true]);
        $data = file_get_contents($filename);
        $this->assertSame('GIF89a', substr($data, 0, 6));
        $this->assertCount(3, $this->getImagine()->load($data)->layers());
    }

    public static function provideExtensionsOfAnimatedGifs()
    {
        return [
            ['.gif'],
            ['.GIF'],
            // The format is unknown: the libraries save the image in the format of its frames
            ['.unknownextension'],
            [''],
        ];
    }

    /**
     * @dataProvider provideWrongAnimationParameters
     *
     * @param mixed $delay
     * @param mixed $loops
     */
    public function testAnimateWithWrongParameters($delay, $loops)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_MULTIPLELAYERS);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        $image = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/pink.gif');
        $layers = $image->layers();
        $this->assertInstanceOf(\Imagine\Image\LayersInterface::class, $layers);

        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/yellow.gif');
        $layers[] = $this->getImage(IMAGINE_TEST_FIXTURESFOLDER . '/blue.gif');

        $target = $this->getTemporaryFilename("delay={$delay}-loops={$loops}.gif");

        $image->save($target, [
            'animated' => true,
            'animated.delay' => $delay,
            'animated.loops' => $loops,
        ]);
    }

    public static function provideWrongAnimationParameters()
    {
        return [
            [-1, 0],
            [500, -1],
            [-1, 10],
            [0, -1],
        ];
    }

    public static function provideInvalidArguments()
    {
        return [
            ['lambda'],
            ['0'],
            ['1'],
            [1.0],
        ];
    }

    public static function provideOutOfBoundsArguments()
    {
        return [
            [-1],
            [2],
        ];
    }

    /**
     * @param string $data
     *
     * @return int|null NULL if the GIF does not contain the number of repetitions
     */
    private static function getRepetitionsStoredInGif($data)
    {
        $position = strpos($data, 'NETSCAPE2.0');
        if ($position === false) {
            return null;
        }
        $unpacked = unpack('v', substr($data, $position + 13, 2));

        return $unpacked[1];
    }
}
