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

use Imagine\Gmagick\DriverInfo;
use Imagine\Gmagick\Imagine;
use Imagine\Image\Box;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Test\Draw\AbstractDrawerTest;

/**
 * @group gmagick
 */
class DrawerTest extends AbstractDrawerTest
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
     * @see \Imagine\Test\Draw\AbstractDrawerTest::getImagine()
     */
    protected function getImagine()
    {
        return new Imagine();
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
        $image = $this->getImagine()->create(new Box(40, 40), (new RGB())->color('fff'));
        $draw($image->draw(), (new CMYK())->color([20, 40, 60, 80]));

        $this->assertSame(\Gmagick::COLORSPACE_RGB, $image->getGmagick()->getimagecolorspace());
        $this->assertSame('#291f14', (string) $image->getColorAt($drawn));
        $this->assertSame('#ffffff', (string) $image->getColorAt($notDrawn));
    }

    public function testTextWithCMYKColorOnRGBImages()
    {
        $image = $this->getImagine()->create(new Box(40, 40), (new RGB())->color('fff'));
        $font = $this->getImagine()->font(IMAGINE_TEST_FIXTURESFOLDER . '/font/Arial.ttf', 30, (new CMYK())->color([20, 40, 60, 80]));
        $image->draw()->text('H', $font, new Point(5, 0));
        $colors = [];
        foreach ($image->histogram() as $color) {
            $colors[(string) $color] = true;
        }

        $this->assertArrayHasKey('#291f14', $colors);
        $this->assertArrayHasKey('#ffffff', $colors);
    }
}
