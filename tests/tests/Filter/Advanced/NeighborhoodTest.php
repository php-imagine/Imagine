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

use Imagine\Filter\Advanced\Neighborhood;
use Imagine\Image\Box;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Test\Filter\FilterTestCase;
use Imagine\Utils\Matrix;

class NeighborhoodTest extends FilterTestCase
{
    /**
     * @dataProvider dataProviderForTestDoesNotRunOutOfBoundAndCalculatesCorrectColors
     *
     * @param \Imagine\Utils\Matrix $matrix
     * @param \Imagine\Image\ImageInterface $image
     */
    public function testDoesNotRunOutOfBoundAndCalculatesCorrectColors($matrix, $image)
    {
        $neighborhood = new Neighborhood($matrix);
        $neighborhood->apply($image);
    }

    public function dataProviderForTestDoesNotRunOutOfBoundAndCalculatesCorrectColors()
    {
        $tests = [];
        {
            $rgb = new RGB();
            $matrix = new Matrix(3, 3, [
                0, 1, 0,
                1, -4, 1,
                0, 1, 0,
            ]);

            $image = $this->getImage();
            $image
                ->expects($this->any())
                ->method('palette')
                ->will($this->returnValue($rgb))
            ;

            $drawer = $this->getDrawer();
            $expectedDraw = new Matrix(3, 3, [
                [168, 36, 255], [0, 0, 0], [197, 255, 255],
                [180, 136, 0], [0, 0, 0], [86, 255, 56],
                [0, 0, 16], [195, 251, 58], [0, 0, 0],
            ]);

            $calls = [];
            for ($y = 0; $y < 3; $y++) {
                for ($x = 0; $x < 3; $x++) {
                    $calls[] = [new Point($x + 1, $y + 1), $rgb->color($expectedDraw->getElementAt($x, $y))];
                }
            }

            $invocationMocker = $drawer
                ->expects($this->exactly(\count($calls)))
                ->method('dot')
            ;

            $invocationMocker = call_user_func_array(
                [$invocationMocker, 'withConsecutive'],
                $calls
            );

            $image
                ->expects($this->any())
                ->method('draw')
                ->will($this->returnValue($drawer))
            ;

            $tests[] = [$matrix, $image];
        }

        return $tests;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\Filter\FilterTestCase::getImage()
     */
    public function getImage()
    {
        $rgb = new RGB();

        $tmpMatrix = new Matrix(5, 5, [
            [12, 12, 42], [24, 23, 32], [75, 35, 81], [43, 98, 128], [98, 244, 200],
            [205, 215, 55], [34, 85, 12], [53, 74, 99], [1, 2, 3], [99, 99, 124],
            [45, 98, 156], [22, 64, 159], [65, 155, 99], [6, 4, 66], [22, 55, 144],
            [66, 42, 67], [124, 54, 86], [12, 21, 64], [22, 63, 74], [1, 5, 7],
            [53, 123, 54], [160, 80, 70], [32, 63, 55], [43, 43, 63], [254, 235, 122],
        ]);

        $image = parent::getImage();

        $image
            ->expects($this->exactly(2))
            ->method('getSize')
            ->will($this->returnValue(new Box(5, 5)))
        ;

        $calls = [];
        $returns = [];
        for ($y = 0; $y < 5; $y++) {
            for ($x = 0; $x < 5; $x++) {
                $element = $tmpMatrix->getElementAt($x, $y);

                $color = $rgb->color($element);

                $calls[] = [new Point($x, $y)];
                $returns[] = $this->returnValue($color);
            }
        }

        $invocationMocker = $image
            ->expects($this->exactly(\count($calls)))
            ->method('getColorAt')
        ;

        $invocationMocker = call_user_func_array(
            [$invocationMocker, 'withConsecutive'],
            $calls
        );

        $invocationMocker = call_user_func_array(
            [$invocationMocker, 'willReturnOnConsecutiveCalls'],
            $returns
        );

        return $image;
    }
}
