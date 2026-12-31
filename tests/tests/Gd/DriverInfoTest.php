<?php

namespace Imagine\Test\Gd;

use Imagine\Gd\DriverInfo;
use Imagine\Image\Format;
use Imagine\Test\Driver\AbstractDriverInfoTest;

/**
 * @group gd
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
        ];
    }
}
