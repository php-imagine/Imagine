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

    public function thicknessProvider()
    {
        return array(
            array(0),
            array(1),
            array(4),
        );
    }

    public function thicknessAndFillProvider()
    {
        $result = array();
        foreach ($this->thicknessProvider() as $thicknessData) {
            $result[] = array_merge($thicknessData, array(false));
            $result[] = array_merge($thicknessData, array(true));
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
     * @param bool $fill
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
        $points = array(new Point(1, 1), new Point(5, 5));
        $cases = array(
            // On opaque images the color is blended
            array($palette->color('00f'), $palette->color(array(128, 0, 127))),
            // On transparent images the color is kept
            array($palette->color('00f', 0), $color),
        );
        foreach ($cases as $case) {
            list($background, $expected) = $case;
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
            array(
                new Point($size->getWidth() / 2, 5),
                new Point($size->getWidth() - 5, $size->getHeight() - 5),
                new Point(5, $size->getHeight() - 5),
            ),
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
            array(
                'top' => new Point(12, 5),
                'right' => new Point(20, 20),
                'left' => new Point(5, 20),
            ),
            $this->getColor('f00'),
            true
        );
        $this->assertSame('#ff0000', (string) $image->getColorAt(new Point(12, 15)));
        $this->assertSame('#ffffff', (string) $image->getColorAt(new Point(2, 2)));
    }

    public function testText()
    {
        if (!$this->getDriverInfo()->hasFeature(Info::FEATURE_TEXTFUNCTIONS)) {
            $this->isGoingToThrowException('Imagine\Exception\NotSupportedException');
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
            $this->isGoingToThrowException('Imagine\Exception\NotSupportedException');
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
