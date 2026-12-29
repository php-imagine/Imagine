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

use Imagine\Test\ImagineTestCase;
use Imagine\Utils\Matrix;

class MatrixTest extends ImagineTestCase
{
    /**
     * @dataProvider dataProviderForTestMatrixHasAtLeastOneElement
     *
     * @param int $width
     * @param int $height
     * @param string|null $exceptionMessage
     */
    public function testMatrixHasAtLeastOneElement($width, $height, $exceptionMessage)
    {
        if ($exceptionMessage !== null) {
            $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException', $exceptionMessage);
        }

        new Matrix($width, $height);
        if ($exceptionMessage === null) {
            $this->assertTrue(true);
        }
    }

    public function dataProviderForTestMatrixHasAtLeastOneElement()
    {
        return array(
            array(0, 1, 'width has to be > 0'),
            array(1, 0, 'height has to be > 0'),
            array(1, 1, null),
        );
    }

    public function testMatrixComplainsIfYouGiveToMuchElements()
    {
        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException', 'there are more provided elements than space in the matrix');
        new Matrix(1, 1, array(1, 1));
    }

    public function testSizeIsRoundedBeforeCountingElements()
    {
        $matrix = new Matrix(2.6, 2, array(1, 2, 3, 4));
        $this->assertSame(3, $matrix->getWidth());
        $this->assertSame(2, $matrix->getHeight());
        $this->assertSame(array(1, 2, 3, 4, 0, 0), $matrix->getValueList());

        $this->isGoingToThrowException('Imagine\Exception\InvalidArgumentException', 'there are more provided elements than space in the matrix');
        new Matrix(2.4, 2.4, array(1, 2, 3, 4, 5));
    }

    public function testElementsGetCorrectlyArrangedAndFilledUp()
    {
        $matrix = new Matrix(3, 3, array(1, 2, 3, 4, 5, 6));

        $this->assertEquals(1, $matrix->getElementAt(0, 0));
        $this->assertEquals(2, $matrix->getElementAt(1, 0));
        $this->assertEquals(3, $matrix->getElementAt(2, 0));
        $this->assertEquals(4, $matrix->getElementAt(0, 1));
        $this->assertEquals(5, $matrix->getElementAt(1, 1));
        $this->assertEquals(6, $matrix->getElementAt(2, 1));

        $this->assertEquals(0, $matrix->getElementAt(0, 2));
        $this->assertEquals(0, $matrix->getElementAt(1, 2));
        $this->assertEquals(0, $matrix->getElementAt(2, 2));
    }

    /**
     * @dataProvider dataProviderForTestElementsOfNonSquareMatrices
     *
     * @param int $width
     * @param int $height
     */
    public function testElementsOfNonSquareMatrices($width, $height)
    {
        $matrix = new Matrix($width, $height, range(1, $width * $height));
        $rows = $matrix->getMatrix();
        $this->assertCount($height, $rows);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $this->assertSame($rows[$y][$x], $matrix->getElementAt($x, $y), "Wrong element at {$x}, {$y}");
            }
        }

        $matrix->setElementAt($width - 1, $height - 1, -1);
        $expected = range(1, $width * $height);
        $expected[$width * $height - 1] = -1;
        $this->assertSame($expected, $matrix->getValueList());
    }

    public function dataProviderForTestElementsOfNonSquareMatrices()
    {
        return array(
            array(3, 2),
            array(2, 3),
            array(5, 1),
            array(1, 5),
        );
    }

    /**
     * @dataProvider dataProviderForTestMatrixCorrectlyGivesOutOfBoundExceptions
     *
     * @param mixed $x
     * @param mixed $y
     * @param mixed $exceptionMessage
     */
    public function testMatrixCorrectlyGivesOutOfBoundExceptions($x, $y, $exceptionMessage)
    {
        $this->isGoingToThrowException('Imagine\Exception\OutOfBoundsException', $exceptionMessage);

        $matrix = new Matrix(1, 1);

        $matrix->getElementAt($x, $y);
    }

    public function dataProviderForTestMatrixCorrectlyGivesOutOfBoundExceptions()
    {
        return array(
            array(0, -1, 'There is no position (0, -1) in this matrix'),
            array(-1, 0, 'There is no position (-1, 0) in this matrix'),
            array(-1, -1, 'There is no position (-1, -1) in this matrix'),
            array(0, 1, 'There is no position (0, 1) in this matrix'),
            array(1, 0, 'There is no position (1, 0) in this matrix'),
            array(1, 1, 'There is no position (1, 1) in this matrix'),
        );
    }

    public function testNormalize()
    {
        $matrix = new Matrix(3, 3, array(
            -1, -1, -1,
            -1, 16, -1,
            -1, -1, -1,
        ));
        $normalizedMatrix = $matrix->normalize();
        $this->assertEquals(
            array(-.125, -.125, -.125, -.125, 2, -.125, -.125, -.125, -.125),
            $normalizedMatrix->getValueList()
        );
        $this->assertEquals(
            array(
                array(-.125, -.125, -.125),
                array(-.125, 2, -.125),
                array(-.125, -.125, -.125),
            ),
            $normalizedMatrix->getMatrix()
        );
        $this->assertEquals(
            array(-1, -1, -1, -1, 16, -1, -1, -1, -1),
            $matrix->getValueList()
        );
        $this->assertEquals(
            array(
                array(-1, -1, -1),
                array(-1, 16, -1),
                array(-1, -1, -1),
            ),
            $matrix->getMatrix()
        );
    }
}
