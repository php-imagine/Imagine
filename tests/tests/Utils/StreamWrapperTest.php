<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Utils;

use Imagine\File\Loader;
use Imagine\Test\ImagineTestCase;
use Imagine\Utils\StreamWrapper;

class StreamWrapperTest extends ImagineTestCase
{
    /**
     * @dataProvider provideSchemes
     *
     * @param string $path
     * @param string $expectedScheme
     */
    public function testGetScheme($path, $expectedScheme)
    {
        MemoryStreamWrapper::register();
        try {
            $this->assertSame($expectedScheme, StreamWrapper::getScheme($path));
        } finally {
            MemoryStreamWrapper::unregister();
        }
    }

    public function provideSchemes()
    {
        return array(
            array('image.png', ''),
            array('/path/to/image.png', ''),
            array('C:\\path\\to\\image.png', ''),
            array('C://path/to/image.png', ''),
            array('png:image.png', ''),
            array('imagine-unregistered://path/to/image.png', ''),
            array('phar://path/to/archive.phar/image.png', ''),
            array('file:///path/to/image.png', 'file'),
            array('imaginetest://path/to/image.png', 'imaginetest'),
            array('ImagineTest://path/to/image.png', 'imaginetest'),
        );
    }

    public function testLoaderReadsWithStreamWrapper()
    {
        $data = file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/google.png');
        MemoryStreamWrapper::register();
        try {
            MemoryStreamWrapper::$files['imaginetest://bucket/google.png'] = $data;
            $loader = new Loader('imaginetest://bucket/google.png');
            $this->assertFalse($loader->isLocalFile());
            $this->assertSame($data, $loader->getData());
        } finally {
            MemoryStreamWrapper::unregister();
        }
    }

    public function testLoaderDoesNotFindFileWithStreamWrapper()
    {
        if (!function_exists('curl_version')) {
            $this->markTestSkipped('Without cURL the loader does not check if the file exists');
        }
        MemoryStreamWrapper::register();
        try {
            $loader = new Loader('imaginetest://bucket/missing.png');
            $this->isGoingToThrowException('Imagine\Exception\NotFoundException');
            $loader->getData();
        } finally {
            MemoryStreamWrapper::unregister();
        }
    }
}
