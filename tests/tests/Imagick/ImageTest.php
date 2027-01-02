<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Imagick;

use Imagine\Exception\NotSupportedException;
use Imagine\Image\Box;
use Imagine\Image\Format;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\PaletteInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Imagick\DriverInfo;
use Imagine\Imagick\Imagine;
use Imagine\Test\Image\AbstractImageTest;

/**
 * @group imagick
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
        return $image->getImagick()->getImageResolution();
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::getSamplingFactors()
     */
    protected function getSamplingFactors(ImageInterface $image)
    {
        return $image->getImagick()->getSamplingFactors();
    }

    /**
     * @dataProvider provideFromAndToPalettes
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::testUsePalette()
     */
    public function testUsePalette($from, $to, $color)
    {
        parent::testUsePalette($from, $to, $color);
    }

    /**
     * @dataProvider provideVariousSources
     *
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Image\AbstractImageTest::testResolutionOnSave()
     */
    public function testResolutionOnSave($source)
    {
        parent::testResolutionOnSave($source);
    }

    /**
     * @doesNotPerformAssertions
     */
    public function testImageResizeUsesProperMethodBasedOnInputAndOutputSizes()
    {
        $imagine = $this->getImagine();

        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/resize/210-design-19933.jpg');

        $filenameLarge = $this->getTemporaryFilename('large.png');
        $image
            ->resize(new Box(1500, 750))
            ->save($filenameLarge)
        ;

        $filenameLarge = $this->getTemporaryFilename('small.png');
        $image
            ->resize(new Box(100, 50))
            ->save($filenameLarge)
        ;
    }

    public function testAnimatedGifResize()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima3.gif');
        $filename = $this->getTemporaryFilename('.gif');
        $image
            ->resize(new Box(150, 100))
            ->save($filename, ['animated' => true])
        ;
        $this->assertImageEquals(
            $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/resize/anima3-150x100.gif'),
            $imagine->open($filename)
        );
    }

    public function testAnimatedGifCrop()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima3.gif');
        $filename = $this->getTemporaryFilename('.gif');
        $image
            ->crop(
                new Point(0, 0),
                new Box(150, 100)
            )
            ->save($filename, ['animated' => true])
        ;
        $this->assertImageEquals(
            $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/crop/anima3-topleft.gif'),
            $imagine->open($filename)
        );
    }

    /**
     * @dataProvider provideTransparentAnimationOperations
     *
     * @param string $method
     */
    public function testTransparentAnimationKeepsUnchangedParts($method, array $arguments)
    {
        $imagine = $this->getImagine();
        $image = call_user_func_array([$imagine->load($this->createTransparentAnimation()), $method], $arguments);
        $saved = $imagine->load($image->get('gif', ['animated' => true]));
        $saved->layers()->coalesce();
        $frames = [];
        foreach ($saved->layers() as $frame) {
            $frames[] = $this->describeTransparentAnimationFrame($frame);
        }
        $this->assertSame(['RB--', 'R-B-', 'R--B'], $frames);
    }

    /**
     * @return array
     */
    public static function provideTransparentAnimationOperations()
    {
        return [
            ['resize', [new Box(20, 20)]],
            ['crop', [new Point(0, 0), new Box(40, 38)]],
            ['thumbnail', [new Box(20, 20)]],
        ];
    }

    public function testStillImageOfTransparentAnimationIsTheFirstFrame()
    {
        $imagine = $this->getImagine();
        $image = $imagine->load($this->createTransparentAnimation());
        $still = $imagine->load($image->get('png'));
        $this->assertSame('RB--', $this->describeTransparentAnimationFrame($still));

        $image = $imagine->load($this->createTransparentAnimation())->thumbnail(new Box(20, 20));
        $image->paste($imagine->create(new Box(4, 20), $image->palette()->color('#0000ff')), new Point(0, 0));
        $still = $imagine->load($image->get('png'));
        $this->assertSame('BB--', $this->describeTransparentAnimationFrame($still));
    }

    public function testEditedTransparentAnimationIsSavedAsStillImage()
    {
        $imagine = $this->getImagine();

        $image = $imagine->load($this->createTransparentAnimation());
        $image->paste($imagine->create(new Box(10, 40), $image->palette()->color('#0000ff')), new Point(0, 0));
        $this->assertSame('BB--', $this->describeTransparentAnimationFrame($imagine->load($image->get('png'))));

        $image = $imagine->load($this->createTransparentAnimation());
        $image->draw()->rectangle(new Point(0, 0), new Point(9, 39), $image->palette()->color('#0000ff'), true);
        $this->assertSame('BB--', $this->describeTransparentAnimationFrame($imagine->load($image->get('png'))));

        $image = $imagine->load($this->createTransparentAnimation())->flipVertically();
        $this->assertSame('R--B', $this->describeTransparentAnimationFrame($imagine->load($image->get('png'))));

        $image = $imagine->load($this->createTransparentAnimation());
        $image->effects()->negative();
        $this->assertSame('B', substr($this->describeTransparentAnimationFrame($imagine->load($image->get('png'))), 0, 1));
    }

    /**
     * Create a GIF with a red bar that never changes and a blue square that moves down.
     *
     * @return string
     */
    private function createTransparentAnimation()
    {
        $animation = new \Imagick();
        foreach ([0, 14, 28] as $top) {
            $draw = new \ImagickDraw();
            $draw->setStrokeAntialias(false);
            $draw->setFillColor('#ff0000');
            $draw->rectangle(0, 0, 9, 39);
            $draw->setFillColor('#0000ff');
            $draw->rectangle(20, $top, 31, $top + 11);
            $animation->newImage(40, 40, new \ImagickPixel('transparent'), 'gif');
            $animation->drawImage($draw);
            $animation->setImageDispose(\Imagick::DISPOSE_BACKGROUND);
        }

        return $animation->getImagesBlob();
    }

    /**
     * Get the colors of the bar and of the three positions of the square (R: red, B: blue, -: transparent).
     *
     *
     * @return string
     */
    private function describeTransparentAnimationFrame(ImageInterface $frame)
    {
        $scale = $frame->getSize()->getWidth() / 40;
        $result = '';
        foreach ([[5, 20], [26, 6], [26, 20], [26, 34]] as $position) {
            $color = $frame->getColorAt(new Point((int) ($position[0] * $scale), (int) ($position[1] * $scale)));
            if ($color->getAlpha() < 50) {
                $result .= '-';
            } else {
                $result .= $color->getRed() > $color->getBlue() ? 'R' : 'B';
            }
        }

        return $result;
    }

    public function testLayersReflectResizedFramesAfterResize()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        $image->resize(new Box(59, 75));
        $layers = $image->layers();
        $this->assertCount(3, $layers);
        $layers->coalesce();
        foreach ($layers as $index => $frame) {
            $this->assertEquals(new Box(59, 75), $frame->getSize(), sprintf('Frame %d should have the resized size', $index));
        }
    }

    public function testLayersReflectCroppedFramesAfterCrop()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        // Crop inside the region where the animation frames actually differ,
        // so that deconstructImages() keeps all the frames
        $image->crop(new Point(110, 70), new Box(50, 40));
        $layers = $image->layers();
        $this->assertCount(3, $layers);
        $layers->coalesce();
        foreach ($layers as $index => $frame) {
            $this->assertEquals(new Box(50, 40), $frame->getSize(), sprintf('Frame %d should have the cropped size', $index));
        }
    }

    public function testAnimatedDelayAndLoopsAreAppliedAfterResize()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        $image->resize(new Box(59, 75));
        $filename = $this->getTemporaryFilename('.gif');
        $image->save($filename, ['animated' => true, 'animated.delay' => 500, 'animated.loops' => 3]);
        $imagick = new \Imagick($filename);
        $delay = $imagick->getImageDelay();
        $imagick->clear();
        $this->assertSame(50, $delay);
        // What getImageIterations() returns depends on the ImageMagick version: check what the file contains
        $data = file_get_contents($filename);
        $this->assertSame(bin2hex('NETSCAPE2.0' . "\x03\x01\x02\x00\x00"), bin2hex(substr($data, (int) strpos($data, 'NETSCAPE2.0'), 16)));
    }

    public function testStripRemovesTheMetadataOfEveryFrame()
    {
        $palette = new RGB();
        $image = $this->getImagine()->create(new Box(10, 10), $palette->color('f00'));
        $image->layers()->add($this->getImagine()->create(new Box(10, 10), $palette->color('0f0')));
        $image->layers()->add($this->getImagine()->create(new Box(10, 10), $palette->color('00f')));
        foreach ($image->getImagick() as $frame) {
            $frame->setImageProperty('comment', 'Hello');
        }

        $image->strip();

        $comments = [];
        foreach ($image->getImagick() as $frame) {
            $comments[] = (string) $frame->getImageProperty('comment');
        }
        $this->assertSame(['', '', ''], $comments);
    }

    public static function provideOperationsOnEveryFrame()
    {
        return [
            ['crop'],
            ['resize'],
            ['rotate'],
        ];
    }

    /**
     * ImageMagick may drop the frames that are identical to the previous one.
     *
     * @dataProvider provideOperationsOnEveryFrame
     *
     * @param string $operation
     */
    public function testRepeatedFramesKeepTheirDelay($operation)
    {
        // Some frames of this animation are identical to the previous one
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/cat.gif');
        $this->assertSame(62, $this->getAnimationDuration($image->getImagick()));

        switch ($operation) {
            case 'crop':
                $image->crop(new Point(10, 10), new Box(100, 100));
                break;
            case 'resize':
                $image->resize(new Box(104, 95));
                break;
            case 'rotate':
                $image->rotate(90);
                break;
        }

        $this->assertSame(62, $this->getAnimationDuration($image->getImagick()));
        $filename = $this->getTemporaryFilename('.gif');
        $image->save($filename, ['animated' => true]);
        $imagick = new \Imagick($filename);
        $duration = $this->getAnimationDuration($imagick);
        $imagick->clear();
        $this->assertSame(62, $duration);
    }

    /**
     * @return int
     */
    private function getAnimationDuration(\Imagick $imagick)
    {
        $result = 0;
        foreach ($imagick as $frame) {
            $result += $frame->getImageDelay();
        }

        return $result;
    }

    public function testOptimize()
    {
        $imagine = $this->getImagine();
        $rgb = new RGB();
        $image = $imagine->create(new Box(100, 100), $rgb->color('#fff'));
        $blackFrame = $imagine->create($image->getSize(), $rgb->color('#000'));
        $image->layers()->add(clone $blackFrame)->add(clone $blackFrame)->add(clone $blackFrame)->add(clone $blackFrame);
        $originalFilename = $this->getTemporaryFilename('not-optimized.gif');
        $image->save($originalFilename, ['animated' => true, 'optimize' => false]);
        $originalSize = filesize($originalFilename);
        $optimizedFilename = $this->getTemporaryFilename('optimized.gif');
        $image->save($optimizedFilename, ['animated' => true, 'optimize' => true]);
        $optimizedSize = filesize($optimizedFilename);
        $this->assertLessThan($originalSize, $optimizedSize);
    }

    /**
     * @doesNotPerformAssertions
     */
    public function testOptimizeWithDifferentFrameSizes()
    {
        $imagine = $this->getImagine();
        $rgb = new RGB();
        $image = $imagine->create(new Box(10, 10), $rgb->color('#fff'));
        $image->layers()->add($imagine->create($image->getSize()->scale(2)), $rgb->color('#fff'));
        $filename = $this->getTemporaryFilename('.gif');
        $image->save($filename, ['animated' => true, 'optimize' => true]);
    }

    public function testMaxColorsOnTransparentBmp()
    {
        $image = $this->getImagine()->open(IMAGINE_TEST_FIXTURESFOLDER . '/trans.png');
        $this->isGoingToThrowException(\Imagine\Exception\NotSupportedException::class);
        $image->get('bmp', ['max_colors' => 16]);
    }

    public function testMaxColorsOnTransparentAnimation()
    {
        $imagine = $this->getImagine();
        $image = $imagine->open(IMAGINE_TEST_FIXTURESFOLDER . '/anima.gif');
        $transparentPoint = new Point(0, 0);
        $this->assertSame(0, $image->getColorAt($transparentPoint)->getAlpha());

        // The colors of all the frames must be reduced, not only the ones from the current frame onwards
        $image->getImagick()->setIteratorIndex(count($image->layers()) - 1);
        $gif = $image->get('gif', ['animated' => true, 'max_colors' => 16]);
        $this->assertColorsReduced(16, $gif);
        $reloaded = $imagine->load($gif);
        $this->assertCount(count($image->layers()), $reloaded->layers());
        $this->assertSame(0, $reloaded->getColorAt($transparentPoint)->getAlpha());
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

    public function testRotateWithCMYKBackgroundKeepsTheImageProperties()
    {
        $palette = new CMYK();
        $image = $this->getImagine()->create(new Box(20, 20), $palette->color([0, 100, 100, 0]));
        $profile = file_get_contents(IMAGINE_TEST_SRCFOLDER . '/resources/Adobe/CMYK/USWebUncoated.icc');
        $imagick = $image->getImagick();
        $imagick->setImageProfile('icc', $profile);
        $imagick->setImageResolution(300, 300);

        $image->rotate(45, $palette->color([20, 40, 60, 80]));

        $this->assertSame($imagick, $image->getImagick());
        $profiles = $imagick->getImageProfiles('icc', true);
        $this->assertSame($profile, $profiles['icc']);
        $this->assertEquals(['x' => 300, 'y' => 300], $imagick->getImageResolution());
    }

    public function testAlphaOfCMYKFilesIsRemovedOnWhite()
    {
        $format = Format::ID_TIFF;
        $driverInfo = static::getDriverInfo();
        try {
            $driverInfo->requireFeature(DriverInfo::FEATURE_COLORSPACECONVERSION);
            $driverInfo->requireFeature(DriverInfo::FEATURE_GETCMYKCOLORSCORRECTLY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        if (!$driverInfo->isFormatWritable($format) || !$driverInfo->isFormatReadable($format)) {
            $this->markTestSkipped("The {$format} format is not supported");
        }
        $imagick = new \Imagick();
        $imagick->newImage(3, 1, 'white');
        $imagick->transformImageColorspace(\Imagick::COLORSPACE_CMYK);
        $imagick->setImageAlphaChannel(\Imagick::ALPHACHANNEL_ACTIVATE);
        // The same color three times: opaque, half transparent, fully transparent
        $imagick->importImagePixels(0, 0, 3, 1, 'CMYKA', \Imagick::PIXEL_CHAR, [51, 102, 153, 204, 255, 51, 102, 153, 204, 128, 51, 102, 153, 204, 0]);
        $imagick->setImageFormat($format);

        $image = $this->getImagine()->load($imagick->getImagesBlob());

        $this->assertSame(PaletteInterface::PALETTE_CMYK, $image->palette()->name());
        $this->assertSame('cmyk(20%, 40%, 60%, 80%)', (string) $image->getColorAt(new Point(0, 0)));
        $this->assertSame('cmyk(10%, 20%, 30%, 40%)', (string) $image->getColorAt(new Point(1, 0)));
        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(2, 0)));
    }
}
