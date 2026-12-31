<?php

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

    public static function provideSchemes()
    {
        return [
            ['image.png', ''],
            ['/path/to/image.png', ''],
            ['C:\\path\\to\\image.png', ''],
            ['C://path/to/image.png', ''],
            ['png:image.png', ''],
            ['imagine-unregistered://path/to/image.png', ''],
            ['phar://path/to/archive.phar/image.png', ''],
            ['file:///path/to/image.png', 'file'],
            ['imaginetest://path/to/image.png', 'imaginetest'],
            ['ImagineTest://path/to/image.png', 'imaginetest'],
        ];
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
            $this->isGoingToThrowException(\Imagine\Exception\NotFoundException::class);
            $loader->getData();
        } finally {
            MemoryStreamWrapper::unregister();
        }
    }
}
