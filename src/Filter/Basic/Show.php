<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Filter\Basic;

use Imagine\Filter\FilterInterface;
use Imagine\Image\ImageInterface;

/**
 * A show filter.
 *
 * @phpstan-import-type SaveOptions from \Imagine\Image\ManipulatorInterface
 */
class Show implements FilterInterface
{
    /**
     * @var string
     */
    private $format;

    /**
     * @var SaveOptions
     */
    private $options;

    /**
     * Constructs the Show filter with given format and options.
     *
     * @param string $format
     * @param SaveOptions $options
     */
    public function __construct($format, array $options = array())
    {
        $this->format = $format;
        $this->options = $options;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Filter\FilterInterface::apply()
     */
    public function apply(ImageInterface $image)
    {
        return $image->show($this->format, $this->options);
    }
}
