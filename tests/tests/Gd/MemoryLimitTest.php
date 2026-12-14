<?php

namespace Imagine\Test\Gd;

use Imagine\Driver\InfoProvider;
use Imagine\Gd\DriverInfo;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Imagine\Test\ImagineTestCase;

/**
 * @group gd
 */
class MemoryLimitTest extends ImagineTestCase implements InfoProvider
{
    /**
     * @var string|false|null
     */
    private $originalMemoryLimit;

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
     * @see \Imagine\Test\ImagineTestCaseBase::setUpBase()
     */
    protected function setUpBase()
    {
        parent::setUpBase();
        if (!defined('GD_BUNDLED') || !GD_BUNDLED) {
            $this->markTestSkipped('The external GD library does not use the PHP memory');
        }
        $this->originalMemoryLimit = ini_get('memory_limit');
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\ImagineTestCaseBase::tearDownBase()
     */
    protected function tearDownBase()
    {
        if (is_string($this->originalMemoryLimit)) {
            ini_set('memory_limit', $this->originalMemoryLimit);
        }
        parent::tearDownBase();
    }

    public function provideMemoryLimitFormats()
    {
        return array(
            array(''),
            array('K'),
            array('k'),
            array('M'),
        );
    }

    /**
     * @dataProvider provideMemoryLimitFormats
     *
     * @param string $suffix
     */
    public function testCreate($suffix)
    {
        $imagine = new Imagine();
        $this->setAvailableMemory(8, $suffix);
        $image = $imagine->create(new Box(500, 500));
        $this->assertSame('500x500 px', (string) $image->getSize());

        $this->isGoingToThrowException('Imagine\Exception\RuntimeException', 'memory_limit');
        $imagine->create(new Box(5000, 5000));
    }

    public function testCreateWithLimitInGigabytes()
    {
        if (memory_get_usage(true) > 512 * 1024 * 1024) {
            $this->markTestSkipped('Too much memory is already in use');
        }
        $imagine = new Imagine();
        ini_set('memory_limit', '1G');

        $this->isGoingToThrowException('Imagine\Exception\RuntimeException', 'memory_limit');
        $imagine->create(new Box(20000, 20000));
    }

    public function testCreateWithoutLimit()
    {
        ini_set('memory_limit', '-1');
        $image = (new Imagine())->create(new Box(500, 500));
        $this->assertSame('500x500 px', (string) $image->getSize());
    }

    public function testLoad()
    {
        $imagine = new Imagine();
        $data = self::createPng(5000, 5000);
        $this->setAvailableMemory(8);

        $this->isGoingToThrowException('Imagine\Exception\RuntimeException', 'memory_limit');
        $imagine->load($data);
    }

    public function testResize()
    {
        $image = (new Imagine())->create(new Box(500, 500));
        $this->setAvailableMemory(8);

        try {
            $image->resize(new Box(5000, 5000));
            $this->fail('resize() should have thrown an exception');
        } catch (\Imagine\Exception\RuntimeException $x) {
            $this->assertRegularExpression('/memory_limit/', $x->getMessage());
        }
        $this->assertSame('500x500 px', (string) $image->getSize());
    }

    /**
     * Create a black and white PNG image, without allocating the memory needed by GD.
     *
     * @param int $width
     * @param int $height
     *
     * @return string
     */
    private static function createPng($width, $height)
    {
        // Every row starts with the filter type, followed by 1 bit per pixel
        $row = str_repeat("\0", 1 + (int) ceil($width / 8));

        return "\x89PNG\r\n\x1a\n"
            . self::createPngChunk('IHDR', pack('NNCCCCC', $width, $height, 1, 0, 0, 0, 0))
            . self::createPngChunk('IDAT', gzcompress(str_repeat($row, $height)))
            . self::createPngChunk('IEND', '')
        ;
    }

    /**
     * @param string $type
     * @param string $data
     *
     * @return string
     */
    private static function createPngChunk($type, $data)
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    /**
     * @param int $megabytes
     * @param string $suffix
     */
    private function setAvailableMemory($megabytes, $suffix = 'M')
    {
        // PHP compares its limit with the real size of the memory it allocated
        $limit = memory_get_usage(true) + $megabytes * 1024 * 1024;
        switch ($suffix) {
            case '':
                $value = (string) $limit;
                break;
            case 'K':
            case 'k':
                $value = ceil($limit / 1024) . $suffix;
                break;
            case 'M':
                $value = ceil($limit / 1024 / 1024) . $suffix;
                break;
        }
        if (ini_set('memory_limit', $value) === false) {
            $this->markTestSkipped("Unable to set the memory_limit PHP setting to {$value}");
        }
    }
}
