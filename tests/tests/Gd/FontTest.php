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

use Imagine\Gd\DriverInfo;
use Imagine\Gd\Imagine;
use Imagine\Image\Palette\RGB;
use Imagine\Test\Image\AbstractFontTest;

/**
 * @group gd
 */
class FontTest extends AbstractFontTest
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
     * @see \Imagine\Test\Image\AbstractFontTest::getImagine()
     */
    protected function getImagine()
    {
        return new Imagine();
    }

    public function testBoxWithUnreadableFont()
    {
        if (!$this->getDriverInfo()->hasFeature(DriverInfo::FEATURE_TEXTFUNCTIONS)) {
            $this->markTestSkipped('The GD text functions are not available');
        }
        $palette = new RGB();
        $font = $this->getImagine()->font(IMAGINE_TEST_FIXTURESFOLDER . '/google.png', 12, $palette->color('000'));
        $this->isGoingToThrowException(\Imagine\Exception\RuntimeException::class, 'Unable to determine the size of the text');
        @$font->box('Imagine');
    }
}
