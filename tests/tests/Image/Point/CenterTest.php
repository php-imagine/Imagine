<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image\Point;

use Imagine\Image\Box;
use Imagine\Image\BoxInterface;
use Imagine\Image\Point;
use Imagine\Image\Point\Center;
use Imagine\Image\PointInterface;
use Imagine\Test\ImagineTestCase;

class CenterTest extends ImagineTestCase
{
    /**
     * @covers \Imagine\Image\Point\Center::getX
     * @covers \Imagine\Image\Point\Center::getY
     *
     * @dataProvider getSizesAndCoordinates
     */
    public function testShouldGetCenterCoordinates(BoxInterface $box, PointInterface $expected)
    {
        $point = new Center($box);

        $this->assertSame($expected->getX(), $point->getX());
        $this->assertSame($expected->getY(), $point->getY());
    }

    /**
     * Data provider for testShouldGetCenterCoordinates.
     *
     * @return array
     */
    public static function getSizesAndCoordinates()
    {
        return [
            [new Box(10, 15), new Point(5, 8)],
            [new Box(40, 23), new Point(20, 12)],
            [new Box(14, 8), new Point(7, 4)],
        ];
    }

    /**
     * @covers \Imagine\Image\Point::getX
     * @covers \Imagine\Image\Point::getY
     * @covers \Imagine\Image\Point::move
     *
     * @dataProvider getMoves
     *
     * @param int $move
     * @param int $x1
     * @param int $y1
     */
    public function testShouldMoveByGivenAmount(BoxInterface $box, $move, $x1, $y1)
    {
        $point = new Center($box);
        $shift = $point->move($move);

        $this->assertEquals($x1, $shift->getX());
        $this->assertEquals($y1, $shift->getY());
    }

    public static function getMoves()
    {
        return [
            [new Box(10, 20), 5, 10, 15],
            [new Box(5, 37), 2, 5, 21],
        ];
    }

    /**
     * @covers \Imagine\Image\Point\Center::__toString
     */
    public function testToString()
    {
        $this->assertEquals('(50, 50)', (string) new Center(new Box(100, 100)));
    }
}
