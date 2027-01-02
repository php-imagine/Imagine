<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Draw;

use Imagine\Driver\Info;
use Imagine\Driver\InfoProvider;
use Imagine\Exception\NotSupportedException;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Grayscale;
use Imagine\Image\Palette\PaletteInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Image\Point\Center;
use Imagine\Test\ImagineTestCase;

abstract class AbstractDrawerTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @return \Imagine\Image\ImagineInterface
     */
    abstract protected function getImagine();

    public static function thicknessProvider()
    {
        return [
            [0],
            [1],
            [4],
        ];
    }

    public static function thicknessAndFillProvider()
    {
        $result = [];
        foreach (self::thicknessProvider() as $thicknessData) {
            $result[] = array_merge($thicknessData, [false]);
            $result[] = array_merge($thicknessData, [true]);
        }

        return $result;
    }

    /**
     * @dataProvider thicknessProvider
     *
     * @param int $thickness
     */
    public function testArc($thickness)
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(40, 30), $this->getColor('fff'));
        $size = $image->getSize();
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->arc(new Center($size), $size->scale(0.5), 0, 180, $this->getColor('f00')));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/arc/thinkness{$thickness}.png", $filename, '', 0.45, $imagine);
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param int $thickness
     * @param bool $fill
     */
    public function testChord($thickness, $fill)
    {
        if ($fill) {
            try {
                $this->getDriverInfo()->requireFeature(Info::FEATURE_DRAWFILLEDCHORDSCORRECTLY);
            } catch (NotSupportedException $x) {
                $this->markTestSkipped($x->getMessage());
            }
        }
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(60, 50), $this->getColor('fff'));
        $fill01 = $fill ? 1 : 0;
        $size = $image->getSize();
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->chord(new Center($size), $size->scale(0.8), 0, 240, $this->getColor('f00'), $fill, $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/chord/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 0.7, $imagine);
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param bool $fill
     * @param int $thickness
     */
    public function testCircle($thickness, $fill)
    {
        if (!$fill && $thickness > 1) {
            try {
                $this->getDriverInfo()->requireFeature(Info::FEATURE_DRAWUNFILLEDCIRCLESWITHTICHKESSCORRECTLY);
            } catch (NotSupportedException $x) {
                $this->markTestSkipped($x->getMessage());
            }
        }
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(20, 20), $this->getColor('fff'));
        $size = $image->getSize();
        $fill01 = $fill ? 1 : 0;
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->circle(new Point((int) $size->getWidth() / 2, (int) $size->getHeight() / 2), 0.8 * min($size->getWidth(), $size->getHeight()) / 2, $this->getColor('f00'), $fill, $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/circle/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 1.2, $imagine);
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param int $thickness
     * @param bool $fill
     */
    public function testEllipse($thickness, $fill)
    {
        if (!$fill && $thickness > 1) {
            try {
                $this->getDriverInfo()->requireFeature(Info::FEATURE_DRAWUNFILLEDELLIPSESWITHTICHKESSCORRECTLY);
            } catch (NotSupportedException $x) {
                $this->markTestSkipped($x->getMessage());
            }
        }
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(30, 20), $this->getColor('fff'));
        $size = $image->getSize();
        $fill01 = $fill ? 1 : 0;
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->ellipse(new Center($size), $size->scale(0.9), $this->getColor('f00'), $fill, $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/ellipse/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 0.6, $imagine);
    }

    /**
     * @dataProvider thicknessProvider
     *
     * @param mixed $thickness
     */
    public function testLine($thickness)
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(30, 20), $this->getColor('fff'));
        $size = $image->getSize();
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->line(new Point(5, 5), new Point($size->getWidth() - 5, $size->getHeight() - 6), $this->getColor('f00'), $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/line/thinkness{$thickness}.png", $filename, '', 0.79, $imagine);
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param bool $fill
     * @param int $thickness
     */
    public function testPieSlice($thickness, $fill)
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(40, 40), $this->getColor('fff'));
        $size = $image->getSize();
        $fill01 = $fill ? 1 : 0;
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->pieSlice(new Point($size->getWidth() / 2, 5), $size->scale(0.9), 45, 135, $this->getColor('f00'), $fill, $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/pieslice/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 0.9, $imagine);
    }

    public function testDot()
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(3, 3), $this->getColor('fff'));
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->dot(new Point(1, 1), $this->getColor('f00')));
        $filename = $this->getTemporaryFilename('.png');
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . '/drawer/dot/dot.png', $filename, '', 0.9, $imagine);
    }

    public static function provideShapesForCMYK()
    {
        return [
            'arc' => [
                static function ($drawer, $color) {
                    $drawer->arc(new Point(20, 20), new Box(30, 30), 0, 180, $color, 6);
                },
                new Point(20, 35),
                new Point(20, 20),
            ],
            'chord' => [
                static function ($drawer, $color) {
                    $drawer->chord(new Point(20, 20), new Box(30, 30), 0, 180, $color, true);
                },
                new Point(20, 28),
                new Point(20, 5),
            ],
            'circle' => [
                static function ($drawer, $color) {
                    $drawer->circle(new Point(20, 20), 10, $color, true);
                },
                new Point(20, 20),
                new Point(2, 2),
            ],
            'ellipse' => [
                static function ($drawer, $color) {
                    $drawer->ellipse(new Point(20, 20), new Box(30, 20), $color, true);
                },
                new Point(20, 20),
                new Point(2, 2),
            ],
            'line' => [
                static function ($drawer, $color) {
                    $drawer->line(new Point(5, 20), new Point(35, 20), $color, 5);
                },
                new Point(20, 20),
                new Point(20, 5),
            ],
            'pie slice' => [
                static function ($drawer, $color) {
                    $drawer->pieSlice(new Point(20, 20), new Box(30, 30), 0, 90, $color, true);
                },
                new Point(25, 25),
                new Point(10, 10),
            ],
            'dot' => [
                static function ($drawer, $color) {
                    $drawer->dot(new Point(20, 20), $color);
                },
                new Point(20, 20),
                new Point(22, 22),
            ],
            'filled rectangle' => [
                static function ($drawer, $color) {
                    $drawer->rectangle(new Point(10, 10), new Point(30, 30), $color, true);
                },
                new Point(20, 20),
                new Point(2, 2),
            ],
            'empty rectangle' => [
                static function ($drawer, $color) {
                    $drawer->rectangle(new Point(10, 10), new Point(30, 30), $color, false, 5);
                },
                new Point(10, 20),
                new Point(20, 20),
            ],
            'polygon' => [
                static function ($drawer, $color) {
                    $drawer->polygon([new Point(10, 10), new Point(30, 10), new Point(20, 30)], $color, true);
                },
                new Point(20, 15),
                new Point(2, 30),
            ],
            'shape in a corner' => [
                static function ($drawer, $color) {
                    $drawer->rectangle(new Point(0, 0), new Point(5, 5), $color, true);
                },
                new Point(0, 0),
                new Point(7, 7),
            ],
            'shape larger than the image' => [
                static function ($drawer, $color) {
                    $drawer->rectangle(new Point(20, 20), new Point(90, 90), $color, true);
                },
                new Point(39, 39),
                new Point(19, 19),
            ],
        ];
    }

    /**
     * @dataProvider provideShapesForCMYK
     *
     * @param callable $draw
     * @param \Imagine\Image\Point $drawn
     * @param \Imagine\Image\Point $notDrawn
     */
    public function testDrawWithCMYKColor($draw, $drawn, $notDrawn)
    {
        $image = $this->createCMYKImage();
        $palette = new CMYK();
        $draw($image->draw(), $palette->color([20, 40, 60, 80]));

        $this->assertSame('cmyk(20%, 40%, 60%, 80%)', (string) $image->getColorAt($drawn));
        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt($notDrawn));
    }

    public function testDrawWithCMYKColorOutsideTheImage()
    {
        $image = $this->createCMYKImage();
        $palette = new CMYK();
        $image->draw()->rectangle(new Point(100, 100), new Point(120, 120), $palette->color([20, 40, 60, 80]), true);

        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(20, 20)));
        $this->assertSame('cmyk(0%, 0%, 0%, 0%)', (string) $image->getColorAt(new Point(39, 39)));
    }

    public function testTextWithCMYKColor()
    {
        $image = $this->createCMYKImage();
        $palette = new CMYK();
        $font = $this->getImagine()->font(IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf', 30, $palette->color([20, 40, 60, 80]));
        $image->draw()->text('H', $font, new Point(5, 0));
        $colors = [];
        for ($y = 0; $y < 40; $y++) {
            for ($x = 0; $x < 40; $x++) {
                $colors[(string) $image->getColorAt(new Point($x, $y))] = true;
            }
        }

        $this->assertArrayHasKey('cmyk(20%, 40%, 60%, 80%)', $colors);
        $this->assertArrayHasKey('cmyk(0%, 0%, 0%, 0%)', $colors);
    }

    /**
     * @dataProvider provideShapesForCMYK
     *
     * @param callable $draw
     * @param \Imagine\Image\Point $drawn
     * @param \Imagine\Image\Point $notDrawn
     */
    public function testDrawWithCMYKColorOnRGBImages($draw, $drawn, $notDrawn)
    {
        $palette = $this->getCMYKPalette();
        $image = $this->getImagine()->create(new Box(40, 40), (new RGB())->color('fff'));
        $draw($image->draw(), $palette->color([20, 40, 60, 80]));

        $this->assertSame('#291f14', (string) $image->getColorAt($drawn));
        $this->assertSame('#ffffff', (string) $image->getColorAt($notDrawn));
    }

    public function testTextWithCMYKColorOnRGBImages()
    {
        $palette = $this->getCMYKPalette();
        $image = $this->getImagine()->create(new Box(40, 40), (new RGB())->color('fff'));
        $font = $this->getImagine()->font(IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf', 30, $palette->color([20, 40, 60, 80]));
        $image->draw()->text('H', $font, new Point(5, 0));
        $colors = [];
        foreach ($image->histogram() as $color) {
            $colors[(string) $color] = true;
        }

        $this->assertArrayHasKey('#291f14', $colors);
        $this->assertArrayHasKey('#ffffff', $colors);
    }

    /**
     * @dataProvider provideShapesForCMYK
     *
     * @param callable $draw
     * @param \Imagine\Image\Point $drawn
     * @param \Imagine\Image\Point $notDrawn
     */
    public function testDrawWithColorsOnGrayscaleImages($draw, $drawn, $notDrawn)
    {
        $image = $this->createGrayscaleImage(40, 40, 'fff');
        $draw($image->draw(), (new RGB())->color('f00'));
        $reloaded = $this->reloadGrayscaleImage($image);

        $this->assertSame('#4c4c4c', (string) $reloaded->getColorAt($drawn));
        $this->assertSame('#ffffff', (string) $reloaded->getColorAt($notDrawn));
    }

    /**
     * @dataProvider provideShapesForCMYK
     *
     * @param callable $draw
     * @param \Imagine\Image\Point $drawn
     * @param \Imagine\Image\Point $notDrawn
     */
    public function testDrawWithTransparentColorsOnGrayscaleImages($draw, $drawn, $notDrawn)
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $image = $this->createGrayscaleImage(40, 40, 'fff');
        $draw($image->draw(), (new RGB())->color('f00', 50));
        $reloaded = $this->reloadGrayscaleImage($image);

        $color = (string) $reloaded->getColorAt($drawn);
        $this->assertNotSame('#ffffff', $color);
        $this->assertSame(substr($color, 1, 2) . substr($color, 1, 2), substr($color, 3));
        $this->assertSame('#ffffff', (string) $reloaded->getColorAt($notDrawn));
    }

    public function testDrawWithCMYKColorOnGrayscaleImages()
    {
        $palette = $this->getCMYKPalette();
        $image = $this->createGrayscaleImage(3, 3, 'fff');
        $image->draw()->dot(new Point(1, 1), $palette->color([20, 40, 60, 80]));
        $reloaded = $this->reloadGrayscaleImage($image);

        $this->assertSame('#212121', (string) $reloaded->getColorAt(new Point(1, 1)));
    }

    public function testTextWithColorOnGrayscaleImages()
    {
        $image = $this->createGrayscaleImage(40, 40, 'fff');
        $font = $this->getImagine()->font(IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf', 30, (new RGB())->color('f00'));
        $image->draw()->text('H', $font, new Point(5, 0));
        $reloaded = $this->reloadGrayscaleImage($image);
        $colors = [];
        foreach ($reloaded->histogram() as $color) {
            $colors[(string) $color] = true;
        }

        $this->assertArrayHasKey('#4c4c4c', $colors);
        $this->assertArrayHasKey('#ffffff', $colors);
    }

    /**
     * @param int $width
     * @param int $height
     * @param string $gray
     *
     * @return \Imagine\Image\ImageInterface
     */
    private function createGrayscaleImage($width, $height, $gray)
    {
        $palette = new Grayscale();
        try {
            $this->getDriverInfo()->requirePaletteSupport($palette);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }

        return $this->getImagine()->create(new Box($width, $height), $palette->color($gray));
    }

    /**
     * Reload an image with a grayscale palette, because getColorAt() reads only one of its channels.
     *
     * @return \Imagine\Image\ImageInterface
     */
    private function reloadGrayscaleImage(ImageInterface $image)
    {
        $reloaded = $this->getImagine()->load($image->get('png'));
        // The other drivers reload it with an RGB palette, so that every channel is checked
        if ($this->getDriverInfo()->hasFeature(Info::FEATURE_DETECTGRAYCOLORSPACE)) {
            $this->assertSame(PaletteInterface::PALETTE_GRAYSCALE, $reloaded->palette()->name());
        }

        return $reloaded;
    }

    /**
     * @return \Imagine\Image\Palette\CMYK
     */
    private function getCMYKPalette()
    {
        $palette = new CMYK();
        try {
            $this->getDriverInfo()->requirePaletteSupport($palette);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }

        return $palette;
    }

    /**
     * @return \Imagine\Image\ImageInterface
     */
    private function createCMYKImage()
    {
        $palette = new CMYK();
        try {
            $this->getDriverInfo()->requirePaletteSupport($palette);
            $this->getDriverInfo()->requireFeature(Info::FEATURE_GETCMYKCOLORSCORRECTLY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }

        return $this->getImagine()->create(new Box(40, 40), $palette->color([0, 0, 0, 0]));
    }

    public function testDrawWithTransparentColor()
    {
        try {
            $this->getDriverInfo()->requireFeature(Info::FEATURE_TRANSPARENCY);
        } catch (NotSupportedException $x) {
            $this->markTestSkipped($x->getMessage());
        }
        $palette = new RGB();
        $imagine = $this->getImagine();
        $color = $palette->color('f00', 50);
        $points = [new Point(1, 1), new Point(5, 5)];
        $cases = [
            // On opaque images the color is blended
            [$palette->color('00f'), $palette->color([128, 0, 127])],
            // On transparent images the color is kept
            [$palette->color('00f', 0), $color],
        ];
        foreach ($cases as $case) {
            [$background, $expected] = $case;
            $image = $imagine->create(new Box(10, 10), $background);
            $image->draw()
                ->dot($points[0], $color)
                ->rectangle(new Point(3, 3), new Point(8, 8), $color, true)
            ;
            $reloaded = $imagine->load($image->get('png'));
            foreach ($points as $point) {
                $this->assertColorSimilar($expected, $reloaded->getColorAt($point), "Background: {$background}, alpha {$background->getAlpha()}, point {$point}", 3);
            }
        }
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param bool $fill
     * @param int $thickness
     */
    public function testRectangle($thickness, $fill)
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(20, 25), $this->getColor('fff'));
        $size = $image->getSize();
        $fill01 = $fill ? 1 : 0;
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->rectangle(new Point(5, 5), new Point($size->getWidth() - 5, $size->getHeight() - 5), $this->getColor('f00'), $fill, $thickness));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/rectangle/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 0.3, $imagine);
    }

    /**
     * @dataProvider thicknessAndFillProvider
     *
     * @param bool $fill
     * @param int $thickness
     */
    public function testPolygon($thickness, $fill)
    {
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(25, 25), $this->getColor('fff'));
        $size = $image->getSize();
        $fill01 = $fill ? 1 : 0;
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->polygon(
            [
                new Point($size->getWidth() / 2, 5),
                new Point($size->getWidth() - 5, $size->getHeight() - 5),
                new Point(5, $size->getHeight() - 5),
            ],
            $this->getColor('f00'),
            $fill,
            $thickness
        ));
        $filename = $this->getTemporaryFilename("thinkness{$thickness}-fill{$fill01}.png");
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . "/drawer/polygon/thinkness{$thickness}-fill{$fill01}.png", $filename, '', 0.7, $imagine);
    }

    public function testPolygonWithStringKeys()
    {
        $image = $this->getImagine()->create(new Box(25, 25), $this->getColor('fff'));
        $image->draw()->polygon(
            [
                'top' => new Point(12, 5),
                'right' => new Point(20, 20),
                'left' => new Point(5, 20),
            ],
            $this->getColor('f00'),
            true
        );
        $this->assertSame('#ff0000', (string) $image->getColorAt(new Point(12, 15)));
        $this->assertSame('#ffffff', (string) $image->getColorAt(new Point(2, 2)));
    }

    public function testText()
    {
        if (!$this->getDriverInfo()->hasFeature(Info::FEATURE_TEXTFUNCTIONS)) {
            $this->isGoingToThrowException(NotSupportedException::class);
        }
        $imagine = $this->getImagine();
        $image = $imagine->create(new Box(60, 60), $this->getColor('fff'));
        $drawer = $image->draw();
        $this->assertSame($drawer, $drawer->text(
            'test',
            $imagine->font(IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf', 12, $this->getColor('f00')),
            new Point(3, 3),
            45
        ));
        $filename = $this->getTemporaryFilename('.png');
        $image->save($filename);
        $this->assertImageEquals(IMAGINE_TEST_FIXTURESFOLDER . '/drawer/text/text.png', $filename, '', 0.9, $imagine);
    }

    public function testDrawASmileyFace()
    {
        $imagine = $this->getImagine();

        $canvas = $imagine->create(new Box(400, 300), $this->getColor('000'));

        $canvas->draw()
            ->chord(new Point(200, 200), new Box(200, 150), 0, 180, $this->getColor('fff'), false)
            ->ellipse(new Point(125, 100), new Box(50, 50), $this->getColor('fff'))
            ->ellipse(new Point(275, 100), new Box(50, 50), $this->getColor('fff'), true);

        $filename = $this->getTemporaryFilename('.png');
        $canvas->save($filename);

        $this->assertFileExists($filename);
    }

    public function testText2()
    {
        if (!$this->getDriverInfo()->hasFeature(Info::FEATURE_TEXTFUNCTIONS)) {
            $this->isGoingToThrowException(NotSupportedException::class);
        }
        $path = IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf';
        $black = $this->getColor('000');
        $file36 = $this->getTemporaryFilename('36.png');
        $file24 = $this->getTemporaryFilename('24.png');
        $file18 = $this->getTemporaryFilename('18.png');
        $file12 = $this->getTemporaryFilename('12.png');

        $imagine = $this->getImagine();
        $canvas = $imagine->create(new Box(400, 300), $this->getColor('fff'));
        $font = $imagine->font($path, 36, $black);

        $canvas->draw()
            ->text('Bulat', $font, new Point(0, 0), 135);

        $canvas->save($file36);

        unset($canvas);

        $this->assertFileExists($file36);

        $canvas = $imagine->create(new Box(400, 300), $this->getColor('fff'));
        $font = $imagine->font($path, 24, $black);

        $canvas->draw()
            ->text('Bulat', $font, new Point(24, 24));

        $canvas->save($file24);

        unset($canvas);

        $this->assertFileExists($file24);

        $canvas = $imagine->create(new Box(400, 300), $this->getColor('fff'));
        $font = $imagine->font($path, 18, $black);

        $canvas->draw()
            ->text('Bulat', $font, new Point(18, 18));

        $canvas->save($file18);

        unset($canvas);

        $this->assertFileExists($file18);

        $canvas = $imagine->create(new Box(400, 300), $this->getColor('fff'));
        $font = $imagine->font($path, 12, $black);

        $canvas->draw()
            ->text('Bulat', $font, new Point(12, 12));

        $canvas->save($file12);

        unset($canvas);

        $this->assertFileExists($file12);
    }

    /**
     * @param string|int[]|int $color
     *
     * @return \Imagine\Image\Palette\Color\RGB
     */
    private function getColor($color)
    {
        static $palette;

        if (!$palette) {
            $palette = new RGB();
        }

        return $palette->color($color);
    }
}
