<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Test\Image\Histogram;

use Imagine\Image\Histogram\Bucket;
use Imagine\Image\Histogram\Range;
use Imagine\Test\ImagineTestCase;

class BucketTest extends ImagineTestCase
{
    private $bucket;

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Test\ImagineTestCaseBase::setUpBase()
     */
    protected function setUpBase()
    {
        $this->bucket = new Bucket(new Range(0, 63));
        $this->assertInstanceOf(\Countable::class, $this->bucket);
    }

    /**
     * @dataProvider getCountAndValues
     *
     * @param int $count
     */
    public function testShouldOnlyRegisterValuesInRange($count, array $values)
    {
        foreach ($values as $value) {
            $this->bucket->add($value);
        }

        $this->assertEquals($count, $this->bucket->count());
    }

    public static function getCountAndValues()
    {
        return [
            [3, [12, 123, 232, 142, 152, 172, 93, 35, 44]],
            [6, [12, 123, 23, 14, 152, 17, 93, 35, 44]],
            [8, [12, 12, 12, 23, 14, 152, 17, 93, 35, 44]],
            [0, [121, 123, 234, 145, 152, 176, 93, 135, 144]],
        ];
    }
}
