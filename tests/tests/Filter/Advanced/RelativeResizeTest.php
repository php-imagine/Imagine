<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Filter\Advanced;

use Imagine\Filter\Advanced\RelativeResize;
use Imagine\Image\Box;
use Imagine\Test\Filter\FilterTestCase;

class RelativeResizeTest extends FilterTestCase
{
    public function testShouldResizeImageAndReturnResult()
    {
        $image = $this->getImage();
        $image->expects($this->once())
            ->method('getSize')
            ->will($this->returnValue(new Box(100, 50)));
        $image->expects($this->once())
            ->method('resize')
            ->with(new Box(200, 100))
            ->will($this->returnValue($image));

        $filter = new RelativeResize('widen', 200);

        $this->assertSame($image, $filter->apply($image));
    }

    public function testUnsupportedMethodIsNamedInTheException()
    {
        $this->isGoingToThrowException(\Imagine\Exception\InvalidArgumentException::class, 'Unsupported method: resize');

        new RelativeResize('resize', 200);
    }
}
