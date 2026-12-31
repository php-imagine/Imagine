<?php

namespace Imagine\Test\Imagick;

use Imagine\Image\Format;
use Imagine\Imagick\DriverInfo;
use Imagine\Test\Driver\AbstractDriverInfoTest;

/**
 * @group imagick
 */
class DriverInfoTest extends AbstractDriverInfoTest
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
     * @see \Imagine\Test\Driver\AbstractDriverInfoTest::provideRequiredFileFormat()
     */
    public static function provideRequiredFileFormat()
    {
        return [
            [Format::ID_GIF],
            [Format::ID_JPEG],
            [Format::ID_PNG],
            [Format::ID_WBMP],
            [Format::ID_XBM],
        ];
    }
}
