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

use Imagine\Image\Format;
use Imagine\Test\ImagineTestCase;

class FormatTest extends ImagineTestCase
{
    public static function formatIdMimeTypeProvider()
    {
        return [
            [Format::ID_JPEG, 'image/jpeg'],
            [Format::ID_WBMP, 'image/vnd.wap.wbmp'],
            [Format::ID_AVIF, 'image/avif'],
            [Format::ID_WEBP, 'image/webp'],
            [Format::ID_TIFF, 'image/tiff'],
            [Format::ID_JP2, 'image/jp2'],
            [Format::ID_PDF, 'application/pdf'],
        ];
    }

    public function testEveryFormatHasASample()
    {
        foreach (Format::getAll() as $format) {
            $this->assertFileExists(IMAGINE_TEST_SRCFOLDER . '/resources/format-samples/sample.' . $format->getID());
        }
    }

    public function testAlternativeIDs()
    {
        $this->assertSame(Format::ID_JPEG, Format::get('JPG')->getID());
        $this->assertSame(Format::ID_TIFF, Format::get('tif')->getID());
    }

    /**
     * @dataProvider formatIdMimeTypeProvider
     *
     * @param string $formatId
     * @param string $expectedMimeType
     */
    public function testMimeTypes($formatId, $expectedMimeType)
    {
        $format = Format::get($formatId);

        $this->assertEquals($format->getMimeType(), $expectedMimeType);
    }
}
