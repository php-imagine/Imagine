<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Imagick;

use Imagine\Driver\InfoProvider;
use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\NotSupportedException;
use Imagine\Exception\OutOfBoundsException;
use Imagine\Exception\RuntimeException;
use Imagine\Factory\ClassFactoryInterface;
use Imagine\Image\AbstractLayers;
use Imagine\Image\Format;
use Imagine\Image\Metadata\MetadataBag;
use Imagine\Image\Palette\PaletteInterface;

class Layers extends AbstractLayers implements InfoProvider
{
    /**
     * The first ImageMagick 6 version that can save animated WebP images.
     *
     * @var string
     */
    public const ANIMATED_WEBP_MIN_VERSION_6 = '6.9.10-85';

    /**
     * The first ImageMagick 7 version that can save animated WebP images.
     *
     * @var string
     */
    public const ANIMATED_WEBP_MIN_VERSION_7 = '7.0.8-68';

    /**
     * @var \Imagine\Imagick\Image
     */
    private $image;

    /**
     * @var \Imagick
     */
    private $resource;

    /**
     * @var int
     */
    private $offset;

    /**
     * @var \Imagine\Imagick\Image[]
     */
    private $layers = [];

    /**
     * @var \Imagine\Image\Palette\PaletteInterface
     */
    private $palette;

    /**
     * @param int $initialOffset
     */
    public function __construct(Image $image, PaletteInterface $palette, \Imagick $resource, $initialOffset = 0)
    {
        $this->image = $image;
        $this->resource = $resource;
        $this->palette = $palette;
        $this->offset = (int) $initialOffset;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\InfoProvider::getDriverInfo()
     * @since 1.3.0
     */
    public static function getDriverInfo($required = true)
    {
        return DriverInfo::get($required);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\LayersInterface::merge()
     */
    public function merge()
    {
        foreach ($this->layers as $offset => $image) {
            try {
                $this->resource->setIteratorIndex($offset);
                $this->resource->setImage($image->getImagick());
            } catch (\ImagickException $e) {
                throw new RuntimeException('Failed to substitute layer', $e->getCode(), $e);
            }
        }
    }

    /**
     * Merge the layers into the image, and forget them: the image is going to be changed, so they would become outdated copies of its frames.
     *
     * @internal
     *
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return void
     */
    public function detach()
    {
        $this->merge();
        $this->layers = [];
    }

    /**
     * Older ImageMagick versions save only one image in a WebP file (they would create one file for every frame).
     *
     * @param string $engineVersion
     *
     * @return bool
     */
    private static function isAnimatedWebpSupportedBy($engineVersion)
    {
        $matches = null;
        if (!preg_match('/^\d+\.\d+\.\d+(-\d+)?/', (string) $engineVersion, $matches)) {
            return true;
        }
        $minVersion = version_compare($matches[0], '7') < 0 ? self::ANIMATED_WEBP_MIN_VERSION_6 : self::ANIMATED_WEBP_MIN_VERSION_7;

        return version_compare($matches[0], $minVersion) >= 0;
    }

    /**
     * Recent ImageMagick versions too save only one image in a WebP file if they are compiled without the WebP mux library: we can't detect it from the version.
     *
     * @return bool
     */
    private static function canCreateAnimatedWebp()
    {
        /** @var bool|null $result */
        static $result;
        if ($result === null) {
            try {
                $imagick = new \Imagick();
                foreach (['red', 'blue'] as $color) {
                    $imagick->newImage(1, 1, new \ImagickPixel($color), 'webp');
                }
                $imagick->setFormat('webp');
                $result = substr_count($imagick->getImagesBlob(), 'ANMF') === 2;
                $imagick->clear();
            } catch (\ImagickException $e) {
                $result = false;
            }
        }

        return $result;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\LayersInterface::animate()
     */
    public function animate($format, $delay, $loops)
    {
        $formatInfo = Format::get($format);
        if ($formatInfo === null || !in_array($formatInfo->getID(), [Format::ID_GIF, Format::ID_WEBP])) {
            throw new InvalidArgumentException('Animated picture is currently only supported on gif and webp');
        }
        if ($formatInfo->getID() === Format::ID_WEBP) {
            $engineVersion = static::getDriverInfo()->getEngineVersion(true);
            if (!self::isAnimatedWebpSupportedBy($engineVersion)) {
                throw new NotSupportedException(sprintf('Animated webp pictures require ImageMagick version %s or higher (or %s or higher for ImageMagick 7), %s provided', self::ANIMATED_WEBP_MIN_VERSION_6, self::ANIMATED_WEBP_MIN_VERSION_7, $engineVersion));
            }
            if (!self::canCreateAnimatedWebp()) {
                throw new NotSupportedException('ImageMagick can\'t create animated webp pictures (it may have been compiled without the WebP mux library)');
            }
        }

        if (!is_int($loops) || $loops < 0) {
            throw new InvalidArgumentException('Loops must be a positive integer.');
        }

        if ($delay !== null && (!is_int($delay) || $delay < 0)) {
            throw new InvalidArgumentException('Delay must be either null or a positive integer.');
        }

        try {
            for ($offset = 0, $count = $this->count(); $offset < $count; $offset++) {
                $layer = $this->extractAt($offset);
                $this->resource->setIteratorIndex($offset);
                $this->resource->setFormat($formatInfo->getID());

                if ($delay !== null) {
                    $layer->getImagick()->setImageDelay((int) round($delay / 10));
                    $layer->getImagick()->setImageTicksPerSecond(100);
                }
                $layer->getImagick()->setImageIterations($loops);

                $this->resource->setImage($layer->getImagick());
            }
        } catch (\ImagickException $e) {
            throw new RuntimeException('Failed to animate layers', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\LayersInterface::coalesce()
     */
    public function coalesce()
    {
        try {
            $coalescedResource = $this->resource->coalesceImages();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Failed to coalesce layers', $e->getCode(), $e);
        }

        $count = $coalescedResource->getNumberImages();
        for ($offset = 0; $offset < $count; $offset++) {
            try {
                $coalescedResource->setIteratorIndex($offset);
                $this->layers[$offset] = $this->createImage($coalescedResource->getImage());
            } catch (\ImagickException $e) {
                throw new RuntimeException('Failed to retrieve layer', $e->getCode(), $e);
            }
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Iterator::current()
     *
     * @return \Imagine\Imagick\Image
     */
    #[\ReturnTypeWillChange]
    public function current()
    {
        return $this->extractAt($this->offset);
    }

    /**
     * Tries to extract layer at given offset.
     *
     * @param int $offset
     *
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return \Imagine\Imagick\Image
     */
    private function extractAt($offset)
    {
        if (!isset($this->layers[$offset])) {
            try {
                $this->resource->setIteratorIndex($offset);
                $this->layers[$offset] = $this->createImage($this->resource->getImage());
            } catch (\ImagickException $e) {
                throw new RuntimeException(sprintf('Failed to extract layer %d', $offset), $e->getCode(), $e);
            }
        }

        return $this->layers[$offset];
    }

    /**
     * {@inheritdoc}
     *
     * @see \Iterator::key()
     *
     * @return int
     */
    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->offset;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Iterator::next()
     *
     * @return mixed
     */
    #[\ReturnTypeWillChange]
    public function next()
    {
        ++$this->offset;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Iterator::rewind()
     *
     * @return void
     */
    #[\ReturnTypeWillChange]
    public function rewind()
    {
        $this->offset = 0;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Iterator::valid()
     *
     * @return bool
     */
    #[\ReturnTypeWillChange]
    public function valid()
    {
        return $this->offset < count($this);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Countable::count()
     *
     * @return int
     */
    #[\ReturnTypeWillChange]
    public function count()
    {
        try {
            return $this->resource->getNumberImages();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Failed to count the number of layers', $e->getCode(), $e);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \ArrayAccess::offsetExists()
     *
     * @return bool
     */
    #[\ReturnTypeWillChange]
    public function offsetExists($offset)
    {
        return is_int($offset) && $offset >= 0 && $offset < count($this);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\LayersInterface::offsetGet()
     *
     * @return \Imagine\Imagick\Image
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return $this->extractAt($offset);
    }

    /**
     * {@inheritdoc}
     *
     * @see \ArrayAccess::offsetSet()
     *
     * @return void
     */
    #[\ReturnTypeWillChange]
    public function offsetSet($offset, $image)
    {
        if (!$image instanceof Image) {
            throw new InvalidArgumentException('Only an Imagick Image can be used as layer');
        }
        // The offsets of the layers are going to change
        $this->detach();

        if ($offset === null) {
            $offset = count($this) - 1;
        } else {
            if (!is_int($offset)) {
                throw new InvalidArgumentException('Invalid offset for layer, it must be an integer');
            }

            if (count($this) < $offset || $offset < 0) {
                throw new OutOfBoundsException(sprintf('Invalid offset for layer, it must be a value between 0 and %d, %d given', count($this), $offset));
            }

            if (isset($this[$offset])) {
                unset($this[$offset]);
                $offset = $offset - 1;
            }
        }

        $frame = $image->getImagick();

        try {
            if (count($this) > 0) {
                $this->resource->setIteratorIndex($offset);
            }
            $this->resource->addImage($frame);
        } catch (\ImagickException $e) {
            throw new RuntimeException('Unable to set the layer', $e->getCode(), $e);
        }

        $this->layers = [];
    }

    /**
     * {@inheritdoc}
     *
     * @see \ArrayAccess::offsetUnset()
     *
     * @return void
     */
    #[\ReturnTypeWillChange]
    public function offsetUnset($offset)
    {
        // The offsets of the layers are going to change
        $this->detach();
        try {
            $this->extractAt($offset);
        } catch (RuntimeException $e) {
            return;
        }

        try {
            $this->resource->setIteratorIndex($offset);
            $this->resource->removeImage();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Unable to remove layer', $e->getCode(), $e);
        }
        $this->layers = [];
    }

    /**
     * @throws \Imagine\Exception\RuntimeException if the class factory does not create the images of this driver
     *
     * @return \Imagine\Imagick\Image
     */
    private function createImage(\Imagick $resource)
    {
        $image = $this->getClassFactory()->createImage(ClassFactoryInterface::HANDLE_IMAGICK, $resource, $this->palette, new MetadataBag());
        if (!$image instanceof Image) {
            throw new RuntimeException(sprintf('The images of %s must be instances of %s, %s created', __CLASS__, Image::class, get_class($image)));
        }

        return $image;
    }
}
