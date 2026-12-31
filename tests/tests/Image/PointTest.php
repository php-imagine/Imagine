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

use Imagine\Image\Box;
use Imagine\Image\BoxInterface;
use Imagine\Image\Point;
use Imagine\Test\ImagineTestCase;

class PointTest extends ImagineTestCase
{
    /**
     * @covers \Imagine\Image\Point::getX
     * @covers \Imagine\Image\Point::getY
     * @covers \Imagine\Image\Point::in
     *
     * @dataProvider getCoordinates
     *
     * @param int $x
     * @param int $y
     * @param bool $expected
     */
    public function testShouldAssignXYCoordinates($x, $y, BoxInterface $box, $expected)
    {
        $coordinate = new Point($x, $y);

        $this->assertEquals($x, $coordinate->getX());
        $this->assertEquals($y, $coordinate->getY());

        $this->assertEquals($expected, $coordinate->in($box));
    }

    /**
     * Data provider for testShouldAssignXYCoordinates.
     *
     * @return array
     */
    public static function getCoordinates()
    {
        return [
            [0, 0, new Box(5, 5), true],
            [5, 15, new Box(5, 5), false],
            [10, 23, new Box(10, 10), false],
            [42, 30, new Box(50, 50), true],
            [81, 16, new Box(50, 10), false],
        ];
    }

    /**
     * @covers \Imagine\Image\Point::__construct
     *
     * @dataProvider getInvalidCoordinates
     *
     * @param int $x
     * @param int $y
     */
    public function testShouldThrowExceptionOnInvalidCoordinates($x, $y)
    {
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class);
        new Point($x, $y);
    }

    /**
     * Data provider for testShouldThrowExceptionOnInvalidCoordinates.
     *
     * @return array
     */
    public static function getInvalidCoordinates()
    {
        return [
            [-1, 0],
            [0, -1],
        ];
    }

    /**
     * @covers \Imagine\Image\Point::getX
     * @covers \Imagine\Image\Point::getY
     * @covers \Imagine\Image\Point::move
     *
     * @dataProvider getMoves
     *
     * @param int $x
     * @param int $y
     * @param int $move
     * @param int $x1
     * @param int $y1
     */
    public function testShouldMoveByGivenAmount($x, $y, $move, $x1, $y1)
    {
        $point = new Point($x, $y);
        $shift = $point->move($move);

        $this->assertEquals($x1, $shift->getX());
        $this->assertEquals($y1, $shift->getY());
    }

    public static function getMoves()
    {
        return [
            [0, 0, 5, 5, 5],
            [20, 30, 5, 25, 35],
            [0, 2, 7, 7, 9],
        ];
    }

    /**
     * @covers \Imagine\Image\Point::__toString
     */
    public function testToString()
    {
        $this->assertEquals('(50, 50)', (string) new Point(50, 50));
    }
}
