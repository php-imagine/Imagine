<?php

/*
 * This file is part of the Imagine package.
 *
 * (c) Bulat Shakirzyanov <mallluhuct@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Imagine\Gmagick;

use Imagine\Driver\InfoProvider;
use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\NotSupportedException;
use Imagine\Exception\OutOfBoundsException;
use Imagine\Exception\RuntimeException;
use Imagine\Factory\ClassFactoryInterface;
use Imagine\Image\AbstractImage;
use Imagine\Image\BoxInterface;
use Imagine\Image\Fill\FillInterface;
use Imagine\Image\Format;
use Imagine\Image\ImageInterface;
use Imagine\Image\Metadata\MetadataBag;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Palette\Color\Gray as GrayColor;
use Imagine\Image\Palette\Color\RGB as RGBColor;
use Imagine\Image\Palette\PaletteInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Imagine\Image\PointInterface;
use Imagine\Image\ProfileInterface;
use Imagine\Utils\AnimatedGif;
use Imagine\Utils\StreamWrapper;

/**
 * Image implementation using the Gmagick PHP extension.
 *
 * @phpstan-import-type SaveOptions from \Imagine\Image\ManipulatorInterface
 */
final class Image extends AbstractImage implements InfoProvider
{
    /**
     * @var \Gmagick
     */
    private $gmagick;

    /**
     * @var \Imagine\Gmagick\Layers|null
     */
    private $layers;

    /**
     * @var \Imagine\Image\Palette\PaletteInterface
     */
    private $palette;

    /**
     * @var array<string, int>|null
     */
    private static $colorspaceMapping = null;

    /**
     * @var \Imagine\Image\Palette\CMYK|null
     */
    private static $cmykPalette = null;

    /**
     * @var \Imagine\Image\Palette\RGB|null
     */
    private static $rgbPalette = null;

    /**
     * Constructs a new Image instance.
     */
    public function __construct(\Gmagick $gmagick, PaletteInterface $palette, MetadataBag $metadata)
    {
        $this->metadata = $metadata;
        $this->gmagick = $gmagick;
        $this->setColorspace($palette);
    }

    /**
     * Destroys allocated gmagick resources.
     */
    public function __destruct()
    {
        if ($this->gmagick instanceof \Gmagick) {
            $this->gmagick->clear();
            $this->gmagick->destroy();
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\AbstractImage::__clone()
     */
    public function __clone()
    {
        // At this point we still share the Gmagick instance and the layers with the original image
        $this->mergeLayers();
        $layersKey = $this->layers === null ? null : $this->layers->key();
        $this->layers = null;
        parent::__clone();
        $this->gmagick = clone $this->gmagick;
        $this->palette = clone $this->palette;
        if ($layersKey !== null) {
            $this->layers = $this->createLayers($layersKey);
        }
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
     * Returns gmagick instance.
     *
     * @return \Gmagick
     */
    public function getGmagick()
    {
        $this->detachLayers();

        return $this->gmagick;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::copy()
     */
    public function copy()
    {
        return clone $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::crop()
     */
    public function crop(PointInterface $start, BoxInterface $size)
    {
        if (!$start->in($this->getSize())) {
            throw new OutOfBoundsException('Crop coordinates must start at minimum 0, 0 position from top left corner, crop height and width must be positive integers and must not exceed the current image borders');
        }

        try {
            $this->applyToEveryFrame(function () use ($start, $size) {
                $this->gmagick->cropimage($size->getWidth(), $size->getHeight(), $start->getX(), $start->getY());
                // GraphicsMagick keeps the position of the cropped area as the page offset
                $this->gmagick->setimagepage(0, 0, 0, 0);
            });
        } catch (\GmagickException $e) {
            throw new RuntimeException('Crop operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::flipHorizontally()
     */
    public function flipHorizontally()
    {
        try {
            $this->applyToEveryFrame(function () {
                $this->gmagick->flopimage();
            });
        } catch (\GmagickException $e) {
            throw new RuntimeException('Horizontal flip operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::flipVertically()
     */
    public function flipVertically()
    {
        try {
            $this->applyToEveryFrame(function () {
                $this->gmagick->flipimage();
            });
        } catch (\GmagickException $e) {
            throw new RuntimeException('Vertical flip operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::strip()
     */
    public function strip()
    {
        try {
            $this->detachLayers();
            $index = $this->gmagick->getimageindex();
            for ($offset = 0, $count = $this->gmagick->getnumberimages(); $offset < $count; $offset++) {
                $this->gmagick->setimageindex($offset);
                try {
                    $this->profileFrame($this->palette->profile());
                } catch (\Exception $e) {
                    // here we discard setting the profile as the previous incorporated profile
                    // is corrupted, let's now strip the image
                }
                $this->gmagick->stripimage();
            }
            $this->gmagick->setimageindex($index);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Strip operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::paste()
     */
    public function paste(ImageInterface $image, PointInterface $start, $alpha = 100)
    {
        if (!$image instanceof self) {
            throw new InvalidArgumentException(sprintf('Gmagick\Image can only paste() Gmagick\Image instances, %s given', get_class($image)));
        }
        $this->detachLayers();
        $image->mergeLayers();

        $alpha = (int) round($alpha);
        if ($alpha < 0 || $alpha > 100) {
            throw new InvalidArgumentException(sprintf('The %1$s argument can range from %2$d to %3$d, but you specified %4$d.', '$alpha', 0, 100, $alpha));
        }

        if ($alpha === 0) {
            return $this;
        }
        if ($alpha < 100 && in_array(PaletteInterface::PALETTE_CMYK, [$this->palette->name(), $image->palette->name()], true)) {
            throw new NotSupportedException('The Gmagick driver doesn\'t support pasting CMYK images with alpha');
        }
        $pasteMe = $this->getGmagickToPaste($image);
        $faded = null;
        try {
            if ($alpha < 100) {
                $faded = self::createFaded($pasteMe, $alpha);
            }
            $this->gmagick->compositeimage($faded === null ? $pasteMe : $faded, \Gmagick::COMPOSITE_DEFAULT, $start->getX(), $start->getY());
            $error = null;
        } catch (\GmagickException $e) {
            $error = $e;
        }
        if ($faded !== null) {
            $faded->destroy();
        }
        if ($pasteMe !== $image->gmagick) {
            $pasteMe->destroy();
        }
        if ($error !== null) {
            throw new RuntimeException('Paste operation failed', $error->getCode(), $error);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::resize()
     */
    public function resize(BoxInterface $size, $filter = ImageInterface::FILTER_UNDEFINED)
    {
        if (!in_array($filter, static::getAllFilterValues(), true)) {
            throw new InvalidArgumentException('Unsupported filter type');
        }
        /** @var array<string, int> $supportedFilters */
        static $supportedFilters = [
            ImageInterface::FILTER_UNDEFINED => \Gmagick::FILTER_UNDEFINED,
            ImageInterface::FILTER_BESSEL => \Gmagick::FILTER_BESSEL,
            ImageInterface::FILTER_BLACKMAN => \Gmagick::FILTER_BLACKMAN,
            ImageInterface::FILTER_BOX => \Gmagick::FILTER_BOX,
            ImageInterface::FILTER_CATROM => \Gmagick::FILTER_CATROM,
            ImageInterface::FILTER_CUBIC => \Gmagick::FILTER_CUBIC,
            ImageInterface::FILTER_GAUSSIAN => \Gmagick::FILTER_GAUSSIAN,
            ImageInterface::FILTER_HANNING => \Gmagick::FILTER_HANNING,
            ImageInterface::FILTER_HAMMING => \Gmagick::FILTER_HAMMING,
            ImageInterface::FILTER_HERMITE => \Gmagick::FILTER_HERMITE,
            ImageInterface::FILTER_LANCZOS => \Gmagick::FILTER_LANCZOS,
            ImageInterface::FILTER_MITCHELL => \Gmagick::FILTER_MITCHELL,
            ImageInterface::FILTER_POINT => \Gmagick::FILTER_POINT,
            ImageInterface::FILTER_QUADRATIC => \Gmagick::FILTER_QUADRATIC,
            ImageInterface::FILTER_SINC => \Gmagick::FILTER_SINC,
            ImageInterface::FILTER_TRIANGLE => \Gmagick::FILTER_TRIANGLE,
        ];

        if (!array_key_exists($filter, $supportedFilters)) {
            $filter = ImageInterface::FILTER_UNDEFINED;
        }

        $gmagickFilter = $supportedFilters[$filter];
        try {
            $this->applyToEveryFrame(function () use ($size, $gmagickFilter) {
                $this->gmagick->resizeimage($size->getWidth(), $size->getHeight(), $gmagickFilter, 1);
            });
        } catch (\GmagickException $e) {
            throw new RuntimeException('Resize operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::rotate()
     */
    public function rotate($angle, ?ColorInterface $background = null)
    {
        try {
            if ($background === null) {
                $background = $this->palette->color('fff');
            }
            $this->applyToEveryFrame(function () use ($angle, $background) {
                $this->rotateFrame($angle, $background);
            });
        } catch (\GmagickException $e) {
            throw new RuntimeException('Rotate operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Apply an operation to the current frame, or to every frame if the image has more than one.
     *
     * @param callable(): void $operation
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return void
     */
    private function applyToEveryFrame(callable $operation)
    {
        $this->detachLayers();
        $count = $this->layers()->count();
        if ($count < 2) {
            $operation();

            return;
        }
        // The frames may be smaller than the image, and placed at an offset
        static::getDriverInfo()->requireFeature(DriverInfo::FEATURE_COALESCELAYERS);
        $index = $this->gmagick->getimageindex();
        $this->gmagick = $this->gmagick->coalesceimages();
        $this->layers = null;
        for ($offset = 0; $offset < $count; $offset++) {
            $this->gmagick->setimageindex($offset);
            $operation();
        }
        $this->deconstructFrames();
        $this->gmagick->setimageindex(min($index, $this->gmagick->getnumberimages() - 1));
    }

    /**
     * Reduce the frames of a coalesced animation to the area that changes from the previous frame, if it's possible.
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function deconstructFrames()
    {
        // GraphicsMagick compares only the colors of the frames: it would miss the changes of the transparency (and of the black of CMYK images, which it keeps in the same channel)
        if ($this->palette->name() === PaletteInterface::PALETTE_CMYK || !method_exists($this->gmagick, 'getimagechannelextrema') || !$this->isOpaque($this->gmagick)) {
            // Complete frames don't need what the previous ones left on the canvas
            for ($offset = 0, $count = $this->gmagick->getnumberimages(); $offset < $count; $offset++) {
                $this->gmagick->setimageindex($offset);
                $this->gmagick->setimagedispose(\Gmagick::DISPOSE_BACKGROUND);
            }

            return;
        }
        // GraphicsMagick can't deconstruct a frame identical to the previous one: let's show the previous one for a longer time
        $previousSignature = null;
        for ($offset = 0, $count = $this->gmagick->getnumberimages(); $offset < $count;) {
            $this->gmagick->setimageindex($offset);
            $signature = $this->gmagick->getimagesignature();
            if ($signature !== $previousSignature) {
                $previousSignature = $signature;
                $offset++;
                continue;
            }
            $delay = $this->gmagick->getimagedelay();
            $this->gmagick->removeimage();
            $count--;
            $this->gmagick->setimageindex($offset - 1);
            $this->gmagick->setimagedelay($this->gmagick->getimagedelay() + $delay);
        }
        if ($count < 2) {
            return;
        }
        try {
            $deconstructed = $this->gmagick->deconstructimages();
        } catch (\GmagickException $x) {
            return;
        }
        if ($deconstructed->getnumberimages() !== $count) {
            return;
        }
        for ($offset = 0; $offset < $count; $offset++) {
            $deconstructed->setimageindex($offset);
            // The opaque frames are drawn over what the previous ones left on the canvas
            $deconstructed->setimagedispose(\Gmagick::DISPOSE_NONE);
        }
        $this->gmagick = $deconstructed;
    }

    /**
     * Rotate the current frame.
     *
     * @param int $angle
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return void
     */
    private function rotateFrame($angle, ColorInterface $background)
    {
        if ($this->palette->name() === PaletteInterface::PALETTE_CMYK) {
            $this->rotateCMYK($angle, $background);
        } else {
            $pixel = $this->getColor($background);

            $this->gmagick->rotateimage($pixel, $angle);

            unset($pixel);
        }
        // GraphicsMagick may leave a page offset (for example when rotating by 90 degrees)
        $this->gmagick->setimagepage(0, 0, 0, 0);
    }

    /**
     * Rotates the current frame of a CMYK image.
     *
     * GraphicsMagick has no syntax for CMYK colors, and it marks the rotated CMYK images as RGB: let's rotate the channels one by one.
     *
     * @param int $angle
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return void
     */
    private function rotateCMYK($angle, ColorInterface $background)
    {
        if (!method_exists($this->gmagick, 'separateimagechannel')) {
            throw new NotSupportedException('The version of Gmagick extension is too old: it can not rotate CMYK images');
        }
        if ($background->getPalette()->name() !== PaletteInterface::PALETTE_CMYK) {
            $background = $this->palette->color((string) $background);
        }
        $channels = [
            [\Gmagick::CHANNEL_MAGENTA, ColorInterface::COLOR_MAGENTA, \Gmagick::COMPOSITE_COPYMAGENTA],
            [\Gmagick::CHANNEL_YELLOW, ColorInterface::COLOR_YELLOW, \Gmagick::COMPOSITE_COPYYELLOW],
            [\Gmagick::CHANNEL_BLACK, ColorInterface::COLOR_KEYLINE, \Gmagick::COMPOSITE_COPYBLACK],
            // The image itself becomes the cyan plane, so that it keeps its color profile and its other properties
            [\Gmagick::CHANNEL_CYAN, ColorInterface::COLOR_CYAN, \Gmagick::COMPOSITE_COPYCYAN],
        ];
        $planes = [];
        try {
            foreach ($channels as [$channel, $component, $composite]) {
                if ($channel === \Gmagick::CHANNEL_CYAN) {
                    $plane = $this->gmagick;
                } else {
                    $plane = $planes[$composite] = $this->gmagick->getimage();
                }
                $plane->separateimagechannel($channel);
                $gray = sprintf('%02x', (int) round($background->getValue($component) * 255 / 100));
                $plane->rotateimage(new \GmagickPixel("#{$gray}{$gray}{$gray}"), $angle);
            }
            $planes[\Gmagick::COMPOSITE_COPYCYAN] = $this->gmagick->getimage();
            $this->gmagick->setimagecolorspace(\Gmagick::COLORSPACE_CMYK);
            foreach ($planes as $composite => $plane) {
                $this->gmagick->compositeimage($plane, $composite, 0, 0);
            }
        } finally {
            foreach ($planes as $plane) {
                $plane->destroy();
            }
        }
    }

    /**
     * Applies options before save or output.
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     *
     * @return void
     */
    private function applyImageOptions(\Gmagick $image, array $options, $path)
    {
        $format = $this->getOutputFormatName($image, $options, $path);

        switch ($format) {
            case 'jpeg':
            case 'jpg':
            case 'pjpeg':
                if (!isset($options['jpeg_quality'])) {
                    if (isset($options['quality'])) {
                        $options['jpeg_quality'] = $options['quality'];
                    }
                }
                if (isset($options['jpeg_quality'])) {
                    $image->setCompressionQuality($options['jpeg_quality']);
                }
                if (isset($options['jpeg_sampling_factors'])) {
                    if (!is_array($options['jpeg_sampling_factors']) || \count($options['jpeg_sampling_factors']) < 1) {
                        throw new InvalidArgumentException('jpeg_sampling_factors option should be an array of integers');
                    }
                    $image->setSamplingFactors(array_map(static function ($factor) {
                        return (int) $factor;
                    }, $options['jpeg_sampling_factors']));
                }
                break;
            case 'png':
                if (!isset($options['png_compression_level'])) {
                    if (isset($options['quality'])) {
                        $options['png_compression_level'] = (int) round((100 - $options['quality']) * 9 / 100);
                    }
                }
                if (isset($options['png_compression_level'])) {
                    if ($options['png_compression_level'] < 0 || $options['png_compression_level'] > 9) {
                        throw new InvalidArgumentException('png_compression_level option should be an integer from 0 to 9');
                    }
                }
                if (isset($options['png_compression_filter'])) {
                    if ($options['png_compression_filter'] < 0 || $options['png_compression_filter'] > 9) {
                        throw new InvalidArgumentException('png_compression_filter option should be an integer from 0 to 9');
                    }
                }
                if (isset($options['png_compression_level']) || isset($options['png_compression_filter'])) {
                    // first digit: compression level (default: 7)
                    $compression = ($options['png_compression_level'] ?? 7) * 10;
                    // second digit: compression filter (default: 5)
                    $compression += $options['png_compression_filter'] ?? 5;
                    $image->setCompressionQuality($compression);
                }
                break;
            case 'webp':
                if (!isset($options['webp_quality'])) {
                    if (isset($options['quality'])) {
                        $options['webp_quality'] = $options['quality'];
                    }
                }
                if (isset($options['webp_quality'])) {
                    $image->setCompressionQuality($options['webp_quality']);
                }
                if (isset($options['webp_lossless'])) {
                    if (method_exists($image, 'setimageoption')) {
                        $image->setimageoption('webp', 'lossless', $options['webp_lossless'] ? 'true' : 'false');
                    } elseif ($options['webp_lossless']) {
                        $image->setCompressionQuality(100);
                    }
                }
                break;
            case 'jxl':
                // GraphicsMagick fails to write JPEG XL images with a quality lower than 5 or with a quality of 100 (lossless)
                if (!empty($options['jxl_lossless'])) {
                    $image->setCompressionQuality(99);
                } else {
                    if (!isset($options['jxl_quality'])) {
                        if (isset($options['quality'])) {
                            $options['jxl_quality'] = $options['quality'];
                        }
                    }
                    if (isset($options['jxl_quality'])) {
                        $image->setCompressionQuality(max(5, min(99, $options['jxl_quality'])));
                    }
                }
                break;
        }
        if (isset($options['resolution-units']) && isset($options['resolution-x']) && isset($options['resolution-y'])) {
            switch ($options['resolution-units']) {
                case ImageInterface::RESOLUTION_PIXELSPERCENTIMETER:
                    $image->setimageunits(\Gmagick::RESOLUTION_PIXELSPERCENTIMETER);
                    break;
                case ImageInterface::RESOLUTION_PIXELSPERINCH:
                    $image->setimageunits(\Gmagick::RESOLUTION_PIXELSPERINCH);
                    break;
                default:
                    throw new InvalidArgumentException('Unsupported image unit format');
            }
            $image->setimageresolution($options['resolution-x'], $options['resolution-y']);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::save()
     */
    public function save($path = null, array $options = [])
    {
        $path = $path === null ? $this->gmagick->getImageFilename() : $path;

        if (trim($path) === '') {
            throw new RuntimeException('You can omit save path only if image has been open from a file');
        }
        if (StreamWrapper::getScheme($path) !== '') {
            return $this->saveWithStreamWrapper($path, $options);
        }

        try {
            $formatName = $this->getOutputFormatName($this->gmagick, $options, $path);
            $maxColors = static::getMaxColorsOption($options, $formatName);
            self::getAlphaChannelOption($options);
            $this->prepareOutput($options, $path);
            $this->write($options, $path, $formatName, $maxColors, static function (\Gmagick $gmagick) use ($path) {
                $gmagick->writeimage($path, true);
            });
            // A copy of the image has been written: save() without a path must still use the last path
            $this->gmagick->setimagefilename($path);
            // The loops stored by the library depend on its version (nothing is done if the output is not a GIF)
            AnimatedGif::setLoopsInFile($path, $this->getAnimationLoops($options));
        } catch (\GmagickException $e) {
            throw $this->createWriteException('Save operation failed', $options, $path, $e);
        }

        return $this;
    }

    /**
     * Creates the exception to be thrown when GraphicsMagick fails to write the image.
     *
     * @param string $message
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @return \Imagine\Exception\RuntimeException
     */
    private function createWriteException($message, array $options, $path, ?\GmagickException $previous = null)
    {
        $code = $previous === null ? 0 : $previous->getCode();
        // We don't check this before writing: other GraphicsMagick versions may be able to do it
        if ($this->getOutputFormatName($this->gmagick, $options, $path) === 'jxl' && ($options['alpha_channel'] ?? ImageInterface::ALPHACHANNEL_ALWAYS) !== ImageInterface::ALPHACHANNEL_NEVER) {
            return new NotSupportedException($message . ': GraphicsMagick may be unable to write JPEG XL images that have an alpha channel (the alpha_channel option can remove it)', $code, $previous);
        }

        return new RuntimeException($message, $code, $previous);
    }

    /**
     * Save the image to a path that only PHP can write to (the underlying library does not support PHP stream wrappers).
     *
     * @param string $path
     * @param SaveOptions $options
     *
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return $this
     */
    private function saveWithStreamWrapper($path, array $options)
    {
        try {
            if (isset($options['format'])) {
                $format = $options['format'];
            } elseif ('' === $format = pathinfo($path, \PATHINFO_EXTENSION)) {
                $format = $this->gmagick->getimageformat();
            }
            $data = $this->get($format, $options);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Save operation failed', $e->getCode(), $e);
        } catch (RuntimeException $e) {
            throw new RuntimeException('Save operation failed', $e->getCode(), $e);
        }
        if (@file_put_contents($path, $data) === false) {
            throw new RuntimeException('Save operation failed');
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::show()
     */
    public function show($format, array $options = [])
    {
        $formatInfo = static::getDriverInfo()->getSupportedFormats()->find($format);
        if ($formatInfo === null) {
            throw new InvalidArgumentException(sprintf(
                'Displaying an image in "%s" format is not supported, please use one of the following formats: "%s"',
                $format,
                implode('", "', static::getDriverInfo()->getSupportedFormats()->getAllIDs())
            ));
        }
        header('Content-type: ' . $formatInfo->getMimeType());
        echo $this->get($format, $options);

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::get()
     */
    public function get($format, array $options = [])
    {
        try {
            $options['format'] = $format;
            $maxColors = static::getMaxColorsOption($options, $format);
            self::getAlphaChannelOption($options);
            $this->prepareOutput($options);
            $data = $this->write($options, null, strtolower($format), $maxColors, static function (\Gmagick $gmagick) {
                // getimagesblob() skips the frames before the current one
                $gmagick->setimageindex(0);

                return $gmagick->getimagesblob();
            });
            // GraphicsMagick doesn't report an error when it lacks the encoder of some formats (like HEIC): it returns an empty string
            if (!is_string($data) || $data === '') {
                throw $this->createWriteException(sprintf('Get operation failed: no data has been created for the "%s" format', $format), $options, null);
            }

            // The loops stored by the library depend on its version (nothing is done if the output is not a GIF)
            return AnimatedGif::setLoops($data, $this->getAnimationLoops($options));
        } catch (\GmagickException $e) {
            throw $this->createWriteException('Get operation failed', $options, null, $e);
        }
    }

    /**
     * Gets the lower-case name of the format of the image to be saved or output.
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @return string
     */
    private function getOutputFormatName(\Gmagick $image, array $options, $path)
    {
        if (isset($options['format'])) {
            $format = $options['format'];
        } elseif ('' !== $extension = pathinfo((string) $path, \PATHINFO_EXTENSION)) {
            $format = $extension;
        } else {
            $format = pathinfo($image->getImageFilename(), \PATHINFO_EXTENSION);
        }

        return strtolower($format);
    }

    /**
     * Writes the image, applying the alpha_channel and max_colors options.
     *
     * @param SaveOptions $options
     * @param string|null $path
     * @param string $formatName
     * @param int|null $maxColors
     * @param callable $writer receives the \Gmagick instance to be written; its result is returned
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return mixed
     */
    private function write(array $options, $path, $formatName, $maxColors, $writer)
    {
        if ($this->palette->name() === PaletteInterface::PALETTE_CMYK && static::getDriverInfo()->getEngineVersion() === '1.3.46') {
            $format = Format::get($formatName);
            if ($format !== null && $format->getID() === Format::ID_JPEG) {
                // It would silently write an RGB file (fixed in GraphicsMagick 1.3.47)
                throw new NotSupportedException('GraphicsMagick 1.3.46 can\'t write CMYK images as JPEG: you need another GraphicsMagick version, or another format');
            }
        }
        $copies = [];
        try {
            $gmagick = $this->createGmagickWithoutAlphaChannel($options, $path);
            if ($gmagick === null) {
                // GraphicsMagick may change the image it writes (for example when the format can't store its colors): let's write a copy
                $gmagick = clone $this->gmagick;
            }
            $copies[] = $gmagick;
            if ($maxColors !== null) {
                $gmagick = $copies[] = $this->createGmagickWithReducedColors($gmagick, $maxColors, $formatName);
            }

            return $writer($gmagick);
        } finally {
            foreach ($copies as $copy) {
                $copy->destroy();
            }
        }
    }

    /**
     * @param SaveOptions $options
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     *
     * @return string
     */
    private static function getAlphaChannelOption(array $options)
    {
        $alphaChannel = $options['alpha_channel'] ?? ImageInterface::ALPHACHANNEL_ALWAYS;
        if (!in_array($alphaChannel, [ImageInterface::ALPHACHANNEL_ALWAYS, ImageInterface::ALPHACHANNEL_NEVER, ImageInterface::ALPHACHANNEL_AUTO], true)) {
            throw new InvalidArgumentException('alpha_channel option should be one of the ImageInterface::ALPHACHANNEL_... constants');
        }

        return $alphaChannel;
    }

    /**
     * Creates a copy of the image to be written without the alpha channel, if the alpha_channel option requires it.
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return \Gmagick|null NULL if the image must be written as it is
     */
    private function createGmagickWithoutAlphaChannel(array $options, $path)
    {
        $alphaChannel = self::getAlphaChannelOption($options);
        // Frames of animations may rely on transparency to show the previous frames
        $isAnimation = ($options['animated'] ?? false) === true;
        if ($alphaChannel === ImageInterface::ALPHACHANNEL_ALWAYS || $isAnimation || !in_array($this->palette->name(), [PaletteInterface::PALETTE_RGB, PaletteInterface::PALETTE_GRAYSCALE], true)) {
            return null;
        }
        if ($alphaChannel === ImageInterface::ALPHACHANNEL_AUTO && !$this->isOpaque($this->gmagick)) {
            return null;
        }
        $background = new \GmagickPixel('white');
        $result = null;
        $index = $this->gmagick->getimageindex();
        try {
            for ($i = 0, $count = $this->gmagick->getnumberimages(); $i < $count; $i++) {
                $this->gmagick->setimageindex($i);
                $frame = $this->gmagick->getimage();
                $frame->setimagebackgroundcolor($background);
                // GraphicsMagick keeps the alpha channel when changing the image type
                $flattened = $frame->flattenimages();
                $frame->destroy();
                if ($result === null) {
                    $result = $flattened;
                } else {
                    $result->addimage($flattened);
                    $flattened->destroy();
                }
            }
            if ($result === null) {
                return null;
            }
            // Some options are not stored in the frames
            $this->applyImageOptions($result, $options, $path);
            if (isset($options['format'])) {
                $result->setimageformat(strtoupper($options['format']));
            }
        } catch (\GmagickException $e) {
            if ($result !== null) {
                $result->destroy();
            }
            throw $e;
        } finally {
            $this->gmagick->setimageindex($index);
        }

        return $result;
    }

    /**
     * Creates a copy of an image, with a reduced number of colors (the colors of the image in memory must not be reduced).
     *
     * @param int $maxColors
     * @param string $formatName
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return \Gmagick
     */
    private function createGmagickWithReducedColors(\Gmagick $gmagick, $maxColors, $formatName)
    {
        $format = Format::get($formatName);
        if ($format !== null && $format->getID() !== Format::ID_GIF && !$this->isOpaque($gmagick)) {
            // GraphicsMagick 1.3.36 writes corrupted PNG8 images with transparency, and BMP palettes can't be transparent
            throw new NotSupportedException('The Gmagick driver can reduce the colors of transparent images only when saving them as GIF: you can remove the transparency with the alpha_channel option');
        }
        $reduced = clone $gmagick;
        try {
            if ($reduced->getnumberimages() > 1) {
                $reduced->quantizeimages($maxColors, \Gmagick::COLORSPACE_RGB, 0, true, false);
            } else {
                $reduced->quantizeimage($maxColors, \Gmagick::COLORSPACE_RGB, 0, true, false);
            }
        } catch (\GmagickException $e) {
            $reduced->destroy();
            throw $e;
        }

        return $reduced;
    }

    /**
     * Checks whether every pixel of every frame is opaque.
     *
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return bool
     */
    private function isOpaque(\Gmagick $gmagick)
    {
        if (!method_exists($gmagick, 'getimagechannelextrema')) {
            throw new NotSupportedException('The version of Gmagick extension is too old: it can not detect if an image is opaque');
        }
        $index = $gmagick->getimageindex();
        try {
            for ($i = 0, $count = $gmagick->getnumberimages(); $i < $count; $i++) {
                $gmagick->setimageindex($i);
                $extrema = $gmagick->getimagechannelextrema(\Gmagick::CHANNEL_OPACITY);
                if ($extrema['maxima'] > 0) {
                    return false;
                }
            }
        } finally {
            $gmagick->setimageindex($index);
        }

        return true;
    }

    /**
     * Get the number of loops of the animation to be generated.
     *
     * @param SaveOptions $options
     *
     * @return int 0 if we are not generating an animation
     */
    private function getAnimationLoops(array $options)
    {
        return ($options['animated'] ?? false) === true ? (int) ($options['animated.loops'] ?? 0) : 0;
    }

    /**
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @return void
     */
    private function prepareOutput(array $options, $path = null)
    {
        if (($options['animated'] ?? false) === true) {
            if (isset($options['format'])) {
                $format = $options['format'];
            } else {
                // The library chooses the format from the file extension: let animate() refuse the formats that can't be animated
                $extension = pathinfo((string) $path, \PATHINFO_EXTENSION);
                $format = Format::get($extension) === null ? Format::ID_GIF : $extension;
            }
            $delay = $options['animated.delay'] ?? null;
            $loops = $options['animated.loops'] ?? 0;

            $options['flatten'] = false;

            $this->layers()->animate($format, $delay, $loops);
        } else {
            $this->layers()->merge();
        }
        $this->applyImageOptions($this->gmagick, $options, $path);

        // flatten only if image has multiple layers
        if (($options['flatten'] ?? true) === true && $this->layers()->count() > 1) {
            $this->flatten();
        }
        if (isset($options['format'])) {
            $this->gmagick->setimageformat(strtoupper($options['format']));
        }
        $this->applyNormalOrientation();
    }

    /**
     * Mark the image as having the normal orientation, if its metadata say so (see the Autorotate filter).
     *
     * The orientation read from the source file would otherwise be saved.
     *
     * @return void
     */
    private function applyNormalOrientation()
    {
        if (!in_array($this->metadata()->get('ifd0.Orientation'), [1, '1'], true)) {
            return;
        }
        try {
            $profile = $this->gmagick->getimageprofile('EXIF');
        } catch (\GmagickException $x) {
            return;
        }
        // Old GraphicsMagick versions ignore the EXIF:Orientation attribute when saving
        $profile = self::setNormalOrientationInExif($profile);
        if ($profile !== null) {
            $this->gmagick->setimageprofile('EXIF', $profile);
        }
    }

    /**
     * @param string $exif the EXIF profile
     *
     * @return string|null NULL if the orientation is not found or is already the normal one
     */
    private static function setNormalOrientationInExif($exif)
    {
        $start = strpos($exif, "Exif\0\0") === 0 ? 6 : 0;
        switch (substr($exif, $start, 2)) {
            case 'II':
                $short = 'v';
                $long = 'V';
                break;
            case 'MM':
                $short = 'n';
                $long = 'N';
                break;
            default:
                return null;
        }
        if (strlen($exif) < $start + 8) {
            return null;
        }
        /** @var array{1: int} $data */
        $data = unpack($long, substr($exif, $start + 4, 4));
        $ifd = $start + $data[1];
        if (strlen($exif) < $ifd + 2) {
            return null;
        }
        /** @var array{1: int} $data */
        $data = unpack($short, substr($exif, $ifd, 2));
        for ($entry = $ifd + 2, $end = $entry + 12 * $data[1]; $entry < $end && $entry + 12 <= strlen($exif); $entry += 12) {
            /** @var array{tag: int, type: int, count: int, value: int} $field */
            $field = unpack($short . 'tag/' . $short . 'type/' . $long . 'count/' . $short . 'value', substr($exif, $entry, 10));
            if ($field['tag'] === 0x0112) {
                // 3: SHORT
                if ($field['type'] !== 3 || $field['count'] !== 1 || $field['value'] === 1) {
                    return null;
                }

                return substr_replace($exif, pack($short, 1), $entry + 8, 2);
            }
        }

        return null;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::__toString()
     */
    public function __toString()
    {
        return $this->get('png');
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::draw()
     */
    public function draw()
    {
        $this->detachLayers();

        return $this->getClassFactory()->createDrawer(ClassFactoryInterface::HANDLE_GMAGICK, $this->gmagick);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::effects()
     */
    public function effects()
    {
        $this->detachLayers();

        return $this->getClassFactory()->createEffects(ClassFactoryInterface::HANDLE_GMAGICK, $this->gmagick);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::getSize()
     */
    public function getSize()
    {
        $this->mergeLayers();
        try {
            $i = $this->gmagick->getimageindex();
            $this->gmagick->setimageindex(0); //rewind
            $width = $this->gmagick->getimagewidth();
            $height = $this->gmagick->getimageheight();
            $this->gmagick->setimageindex($i);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Get size operation failed', $e->getCode(), $e);
        }

        return $this->getClassFactory()->createBox($width, $height);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::applyMask()
     */
    public function applyMask(ImageInterface $mask)
    {
        if (!$mask instanceof self) {
            throw new InvalidArgumentException('Can only apply instances of Imagine\Gmagick\Image as masks');
        }

        $size = $this->getSize();
        $maskSize = $mask->getSize();

        if ($size != $maskSize) {
            throw new InvalidArgumentException(sprintf('The given mask doesn\'t match current image\'s size, current mask\'s dimensions are %s, while image\'s dimensions are %s', $maskSize, $size));
        }
        $this->detachLayers();

        static::getDriverInfo()->requireFeature(DriverInfo::FEATURE_NEGATEIMAGE);

        try {
            $mask = $mask->mask();
            $alpha = $mask->gmagick;
            $canSeparateChannels = method_exists($alpha, 'separateimagechannel');
            if ($canSeparateChannels) {
                // If the mask had an alpha channel, GraphicsMagick would use it instead of the colors
                $alpha->separateimagechannel(\Gmagick::CHANNEL_RED);
            }
            // The black pixels of the composed image are the ones that become transparent
            $alpha->negateimage(false, \Gmagick::CHANNEL_ALL);
            if ($canSeparateChannels) {
                // The pixels that are already transparent must remain transparent
                $opacity = $this->gmagick->getimage();
                $opacity->separateimagechannel(\Gmagick::CHANNEL_OPACITY);
                $opacity->negateimage(false, \Gmagick::CHANNEL_ALL);
                $alpha->compositeimage($opacity, \Gmagick::COMPOSITE_MULTIPLY, 0, 0);
                $opacity->destroy();
            }
            $this->gmagick->compositeimage($alpha, \Gmagick::COMPOSITE_COPYOPACITY, 0, 0);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Apply mask operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::mask()
     */
    public function mask()
    {
        $mask = $this->copy();

        try {
            $mask->gmagick->modulateimage(100, 0, 100);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Mask operation failed', $e->getCode(), $e);
        }

        return $mask;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::fill()
     */
    public function fill(FillInterface $fill)
    {
        $this->detachLayers();
        $size = $this->getSize();
        $width = $size->getWidth();
        $height = $size->getHeight();
        try {
            if ($this->palette->name() === PaletteInterface::PALETTE_CMYK) {
                return $this->fillCMYK($fill, $width, $height);
            }
            // GraphicsMagick doesn't draw points with different opacities reliably: we build the pixels of a PAM image
            $pixels = '';
            $isOpaque = true;
            $isGray = $this->palette->name() === PaletteInterface::PALETTE_GRAYSCALE;
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $color = $fill->getColor(new Point($x, $y));
                    if ($isGray) {
                        $color = self::getGrayColor($color);
                    }
                    $rgb = (string) $color;
                    if ($rgb[0] !== '#') {
                        $rgb = self::getRGBString($color);
                    }
                    if ($color->isOpaque()) {
                        $alpha = 255;
                    } else {
                        $alpha = (int) round($color->getAlpha() * 255 / 100);
                        $isOpaque = false;
                    }
                    $pixels .= pack('H6C', substr($rgb, 1), $alpha);
                }
            }
            $layer = new \Gmagick();
            $layer->readimageblob("P7\nWIDTH {$width}\nHEIGHT {$height}\nDEPTH 4\nMAXVAL 255\nTUPLTYPE RGB_ALPHA\nENDHDR\n{$pixels}");
            if (!$isOpaque) {
                $this->activateAlphaChannel();
            }
            $this->gmagick->compositeimage($layer, \Gmagick::COMPOSITE_COPY, 0, 0);
            $layer->destroy();
        } catch (\GmagickException $e) {
            throw new RuntimeException('Fill operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Fill a CMYK image.
     *
     * @param int $width
     * @param int $height
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return $this
     */
    private function fillCMYK(FillInterface $fill, $width, $height)
    {
        $pixels = '';
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixels .= self::packCMYKColor($fill->getColor(new Point($x, $y)));
            }
        }
        $layer = self::createFromCMYKPixels($width, $height, $pixels);
        try {
            $this->gmagick->compositeimage($layer, \Gmagick::COMPOSITE_COPY, 0, 0);
        } finally {
            $layer->destroy();
        }

        return $this;
    }

    /**
     * Make sure that GraphicsMagick stores the transparency that we are going to add to the current frame.
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function activateAlphaChannel()
    {
        if (!method_exists($this->gmagick, 'getimagechannelextrema')) {
            return;
        }
        $extrema = $this->gmagick->getimagechannelextrema(\Gmagick::CHANNEL_OPACITY);
        // Images with transparent pixels already have the alpha channel
        if ($extrema['maxima'] == 0) {
            $this->gmagick->setimagetype($this->palette->name() === PaletteInterface::PALETTE_GRAYSCALE ? \Gmagick::IMGTYPE_GRAYSCALEMATTE : \Gmagick::IMGTYPE_TRUECOLORMATTE);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::histogram()
     */
    public function histogram()
    {
        $this->mergeLayers();
        try {
            $pixels = $this->gmagick->getimagehistogram();
        } catch (\GmagickException $e) {
            throw new RuntimeException('Error while fetching histogram', $e->getCode(), $e);
        }

        $image = $this;

        return array_map(static function (\GmagickPixel $pixel) use ($image) {
            return $image->pixelToColor($pixel);
        }, $pixels);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::getColorAt()
     */
    public function getColorAt(PointInterface $point)
    {
        if (!$point->in($this->getSize())) {
            throw new InvalidArgumentException(sprintf('Error getting color at point [%s,%s]. The point must be inside the image of size [%s,%s]', $point->getX(), $point->getY(), $this->getSize()->getWidth(), $this->getSize()->getHeight()));
        }

        try {
            $cropped = clone $this->gmagick;
            $histogram = $cropped
                ->rollimage(-$point->getX(), -$point->getY())
                ->cropImage(1, 1, 0, 0)
                ->getImageHistogram();
        } catch (\GmagickException $e) {
            throw new RuntimeException('Unable to get the pixel', $e->getCode(), $e);
        }

        $pixel = array_shift($histogram);

        unset($histogram, $cropped);

        if ($pixel === null) {
            throw new RuntimeException('Unable to get the pixel');
        }

        return $this->pixelToColor($pixel);
    }

    /**
     * Returns a color given a pixel, depending the Palette context.
     *
     * Note : this method is public for PHP 5.3 compatibility
     *
     *
     * @throws \Imagine\Exception\InvalidArgumentException In case a unknown color is requested
     *
     * @return \Imagine\Image\Palette\Color\ColorInterface
     */
    public function pixelToColor(\GmagickPixel $pixel)
    {
        /** @var array<string, int> $colorMapping */
        static $colorMapping = [
            ColorInterface::COLOR_RED => \Gmagick::COLOR_RED,
            ColorInterface::COLOR_GREEN => \Gmagick::COLOR_GREEN,
            ColorInterface::COLOR_BLUE => \Gmagick::COLOR_BLUE,
            ColorInterface::COLOR_CYAN => \Gmagick::COLOR_CYAN,
            ColorInterface::COLOR_MAGENTA => \Gmagick::COLOR_MAGENTA,
            ColorInterface::COLOR_YELLOW => \Gmagick::COLOR_YELLOW,
            ColorInterface::COLOR_KEYLINE => \Gmagick::COLOR_BLACK,
            // There is no gray component in \Gmagick, let's use one of the RGB comp
            ColorInterface::COLOR_GRAY => \Gmagick::COLOR_RED,
        ];

        $alpha = null;
        if ($this->palette->supportsAlpha()) {
            if (defined('Gmagick::COLOR_ALPHA')) {
                try {
                    $alpha = (int) round($pixel->getcolorvalue(\Gmagick::COLOR_ALPHA) * 100);
                } catch (\GmagickPixelException $e) {
                }
            }
            if ($alpha === null && defined('Gmagick::COLOR_OPACITY')) {
                try {
                    $alpha = (int) round(100 - $pixel->getcolorvalue(\Gmagick::COLOR_OPACITY) * 100);
                } catch (\GmagickPixelException $e) {
                }
            }
        }

        $multiplier = $this->palette()->getChannelsMaxValue();

        return $this->palette->color(array_map(static function ($color) use ($multiplier, $pixel, $colorMapping) {
            if (!isset($colorMapping[$color])) {
                throw new InvalidArgumentException(sprintf('Color %s is not mapped in Gmagick', $color));
            }

            $value = $pixel->getcolorvalue($colorMapping[$color]);
            if ($color === ColorInterface::COLOR_KEYLINE && $value === 0.0 && defined('Gmagick::COLOR_OPACITY')) {
                // GraphicsMagick returns the black of the CMYK pixels as their opacity
                $value = $pixel->getcolorvalue(\Gmagick::COLOR_OPACITY);
            }

            return $value * $multiplier;
        }, $this->palette->pixelDefinition()), $alpha);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::layers()
     */
    public function layers()
    {
        if ($this->layers === null) {
            $this->layers = $this->createLayers();
        }

        return $this->layers;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::interlace()
     */
    public function interlace($scheme)
    {
        /** @var array<string, int> $supportedInterlaceSchemes */
        static $supportedInterlaceSchemes = [
            ImageInterface::INTERLACE_NONE => \Gmagick::INTERLACE_NO,
            ImageInterface::INTERLACE_LINE => \Gmagick::INTERLACE_LINE,
            ImageInterface::INTERLACE_PLANE => \Gmagick::INTERLACE_PLANE,
            ImageInterface::INTERLACE_PARTITION => \Gmagick::INTERLACE_PARTITION,
        ];

        if (!array_key_exists($scheme, $supportedInterlaceSchemes)) {
            throw new InvalidArgumentException('Unsupported interlace type');
        }

        $this->gmagick->setInterlaceScheme($supportedInterlaceSchemes[$scheme]);

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::usePalette()
     */
    public function usePalette(PaletteInterface $palette)
    {
        if ($this->palette->name() === $palette->name()) {
            return $this;
        }

        $colorspaceMapping = self::getColorspaceMapping();
        if (!isset($colorspaceMapping[$palette->name()])) {
            throw new InvalidArgumentException(sprintf('The palette %s is not supported by Gmagick driver', $palette->name()));
        }

        try {
            $this->detachLayers();
            $index = $this->gmagick->getimageindex();
            for ($offset = 0, $count = $this->gmagick->getnumberimages(); $offset < $count; $offset++) {
                $this->gmagick->setimageindex($offset);
                if (!$palette->supportsAlpha()) {
                    // GraphicsMagick would keep the transparency, and it can't blend CMYK colors
                    $this->removeTransparency();
                }
                if (self::getEmbeddedColorProfile($this->gmagick) === '') {
                    $this->profileFrame($this->palette->profile());
                }
                $this->profileFrame($palette->profile());
                $this->gmagick->setimagecolorspace($colorspaceMapping[$palette->name()]);
            }
            $this->gmagick->setimageindex($index);
            // The layers are bound to the palette
            $this->layers = null;

            $this->setColorspace($palette);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Failed to set colorspace', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::palette()
     */
    public function palette()
    {
        return $this->palette;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::profile()
     */
    public function profile(ProfileInterface $profile)
    {
        $this->detachLayers();
        try {
            $index = $this->gmagick->getimageindex();
            for ($offset = 0, $count = $this->gmagick->getnumberimages(); $offset < $count; $offset++) {
                $this->gmagick->setimageindex($offset);
                $this->profileFrame($profile);
            }
            $this->gmagick->setimageindex($index);
        } catch (\GmagickException $e) {
            throw new RuntimeException(sprintf('Unable to add profile %s to image', $profile->name()), $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Assign a color profile to the current frame, converting its colors if it already has one.
     *
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return void
     */
    private function profileFrame(ProfileInterface $profile)
    {
        try {
            $this->gmagick->profileimage('ICM', $profile->data());
        } catch (\GmagickException $e) {
            if (strpos($e->getMessage(), 'LCMS encoding not enabled') !== false) {
                throw new RuntimeException(sprintf('Unable to add profile %s to image, be sue to compile graphicsmagick with `--with-lcms2` option', $profile->name()), $e->getCode(), $e);
            }

            throw new RuntimeException(sprintf('Unable to add profile %s to image', $profile->name()), $e->getCode(), $e);
        }
    }

    /**
     * Apply to the image the changes made to its single layers (which are copies of the frames).
     * To be called before reading the image.
     *
     * @return void
     */
    private function mergeLayers()
    {
        if ($this->layers !== null) {
            $index = $this->gmagick->getimageindex();
            $this->layers->merge();
            $this->gmagick->setimageindex($index);
        }
    }

    /**
     * Apply to the image the changes made to its single layers, which won't be bound to the image anymore (their copies of the frames would otherwise replace the frames we are going to change).
     * To be called before changing the image.
     *
     * @return void
     */
    private function detachLayers()
    {
        if ($this->layers !== null) {
            $index = $this->gmagick->getimageindex();
            $this->layers->detach();
            $this->gmagick->setimageindex($index);
        }
    }

    /**
     * Get the Gmagick instance to be pasted into this image: it's a new instance if the colors have to be converted to our color profile.
     *
     *
     * @return \Gmagick
     */
    private function getGmagickToPaste(self $image)
    {
        if ($image->palette->name() !== $this->palette->name()) {
            return $image->gmagick;
        }
        $theirProfile = self::getEmbeddedColorProfile($image->gmagick);
        $ourProfile = self::getEmbeddedColorProfile($this->gmagick);
        if ($theirProfile === $ourProfile) {
            return $image->gmagick;
        }
        $converted = null;
        try {
            // Images without a color profile are assumed to use the default one of their palette, as strip() does
            $theirData = $theirProfile === '' ? $image->palette->profile()->data() : $theirProfile;
            $ourData = $ourProfile === '' ? $this->palette->profile()->data() : $ourProfile;
            if ($theirData === $ourData) {
                return $image->gmagick;
            }
            $converted = $image->gmagick->getimage();
            if ($theirProfile === '') {
                $converted->profileimage('ICM', $theirData);
            }
            $converted->profileimage('ICM', $ourData);

            return $converted;
        } catch (\Exception $e) {
            // Color profiles can't be used (unsupported by GraphicsMagick, or corrupted): paste the pixels as they are
            if ($converted !== null) {
                $converted->destroy();
            }

            return $image->gmagick;
        }
    }

    /**
     * @return string empty string if the image doesn't have a color profile
     */
    private static function getEmbeddedColorProfile(\Gmagick $gmagick)
    {
        try {
            return (string) $gmagick->getimageprofile('ICM');
        } catch (\GmagickException $e) {
            return '';
        }
    }

    /**
     * Flatten the image.
     *
     * @return void
     */
    private function flatten()
    {
        // @see http://pecl.php.net/bugs/bug.php?id=22435
        if (method_exists($this->gmagick, 'flattenImages')) {
            try {
                $this->gmagick = $this->gmagick->flattenImages();
            } catch (\GmagickException $e) {
                throw new RuntimeException('Flatten operation failed', $e->getCode(), $e);
            }
        }
    }

    /**
     * @return \GmagickPixel
     */
    private function getColor(ColorInterface $color)
    {
        return self::createPixel($this->palette->name() === PaletteInterface::PALETTE_GRAYSCALE ? self::getGrayColor($color) : $color);
    }

    /**
     * Create a GmagickPixel instance representing a color.
     *
     * @internal
     *
     * @return \GmagickPixel
     */
    public static function createPixel(ColorInterface $color)
    {
        return new \GmagickPixel(self::getColorString($color));
    }

    /**
     * Get the GraphicsMagick representation of a color.
     *
     * @internal
     *
     * @return string
     */
    public static function getColorString(ColorInterface $color)
    {
        $string = self::getRGBString($color);
        if (!$color->isOpaque()) {
            // GraphicsMagick wants the opacity (that is, the opposite of the alpha) as the fourth channel
            $string .= sprintf('%02x', (int) round((100 - $color->getAlpha()) * 255 / 100));
        }

        return $string;
    }

    /**
     * Get the #rrggbb representation of a color (GraphicsMagick has no syntax for CMYK colors).
     *
     * @internal
     *
     * @return string
     */
    public static function getRGBString(ColorInterface $color)
    {
        $string = (string) $color;
        if ($string[0] !== '#') {
            if (self::$rgbPalette === null) {
                self::$rgbPalette = new RGB();
            }
            $string = (string) self::$rgbPalette->color($string);
        }

        return $string;
    }

    /**
     * Get the gray to be used in place of a color (the images with a grayscale palette must contain only grays).
     *
     * @internal
     *
     * @return \Imagine\Image\Palette\Color\ColorInterface
     */
    public static function getGrayColor(ColorInterface $color)
    {
        if ($color instanceof GrayColor) {
            return $color;
        }
        if (!$color instanceof RGBColor) {
            if (self::$rgbPalette === null) {
                self::$rgbPalette = new RGB();
            }
            $color = self::$rgbPalette->color((string) $color);
        }

        return $color->grayscale();
    }

    /**
     * Get the raw values of a CMYK pixel, to be used with createFromCMYKPixels().
     *
     * @internal
     *
     * @throws \Imagine\Exception\NotSupportedException
     *
     * @return string
     */
    public static function packCMYKColor(ColorInterface $color)
    {
        return pack('C4', ...self::getCMYKValues($color));
    }

    /**
     * Get the cyan, magenta, yellow and black of a color, from 0 to 255.
     *
     * @internal
     *
     * @throws \Imagine\Exception\NotSupportedException
     *
     * @return int[]
     */
    public static function getCMYKValues(ColorInterface $color)
    {
        if ($color->getPalette()->name() !== PaletteInterface::PALETTE_CMYK) {
            if (!$color->isOpaque()) {
                throw new NotSupportedException('The Gmagick driver doesn\'t support transparent colors on CMYK images');
            }
            if (self::$cmykPalette === null) {
                self::$cmykPalette = new CMYK();
            }
            $color = self::$cmykPalette->color((string) $color);
        }

        return [
            (int) round($color->getValue(ColorInterface::COLOR_CYAN) * 255 / 100),
            (int) round($color->getValue(ColorInterface::COLOR_MAGENTA) * 255 / 100),
            (int) round($color->getValue(ColorInterface::COLOR_YELLOW) * 255 / 100),
            (int) round($color->getValue(ColorInterface::COLOR_KEYLINE) * 255 / 100),
        ];
    }

    /**
     * Create a CMYK image from the raw values of its pixels (GraphicsMagick has no syntax for CMYK colors).
     *
     * @internal
     *
     * @param int $width
     * @param int $height
     * @param string $pixels the values returned by packCMYKColor() for every pixel
     *
     * @throws \GmagickException
     *
     * @return \Gmagick
     */
    public static function createFromCMYKPixels($width, $height, $pixels)
    {
        $gmagick = new \Gmagick();
        // With a MAXVAL of 100 GraphicsMagick would not scale the black
        $gmagick->readimageblob("P7\nWIDTH {$width}\nHEIGHT {$height}\nDEPTH 4\nMAXVAL 255\nTUPLTYPE CMYK\nENDHDR\n{$pixels}");

        return $gmagick;
    }

    /**
     * Create a copy of an image, with the opacity of every pixel scaled.
     *
     * @internal
     *
     * @param int $alpha from 0 to 100
     *
     * @throws \GmagickException
     *
     * @return \Gmagick
     */
    public static function createFaded(\Gmagick $gmagick, $alpha)
    {
        $faded = new \Gmagick();
        $faded->newimage($gmagick->getimagewidth(), $gmagick->getimageheight(), sprintf('#000000%02x', (int) round((100 - $alpha) * 255 / 100)));
        $faded->compositeimage($gmagick, \Gmagick::COMPOSITE_IN, 0, 0);

        return $faded;
    }

    /**
     * Removes the transparency of the current frame, as if the image were on a white sheet.
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function removeTransparency()
    {
        $layer = new \Gmagick();
        $layer->newimage($this->gmagick->getimagewidth(), $this->gmagick->getimageheight(), self::getColorString($this->palette->color('fff')));
        $layer->compositeimage($this->gmagick, \Gmagick::COMPOSITE_OVER, 0, 0);
        // Copying the pixels keeps the color profile and the other properties of the image
        $this->gmagick->compositeimage($layer, \Gmagick::COMPOSITE_COPY, 0, 0);
        $layer->destroy();
    }

    /**
     * Sets colorspace and image type, assigns the palette.
     *
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     *
     * @return void
     */
    private function setColorspace(PaletteInterface $palette)
    {
        $colorspaceMapping = self::getColorspaceMapping();
        if (!isset($colorspaceMapping[$palette->name()])) {
            throw new InvalidArgumentException(sprintf('The palette %s is not supported by Gmagick driver', $palette->name()));
        }

        $this->gmagick->setimagecolorspace($colorspaceMapping[$palette->name()]);
        $this->palette = $palette;
        if (!$palette->supportsAlpha()) {
            $this->removeAlphaChannelFromCMYKFrames();
        }
    }

    /**
     * Removes the alpha channel from the CMYK frames, as if they were on a white sheet.
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function removeAlphaChannelFromCMYKFrames()
    {
        if (!method_exists($this->gmagick, 'separateimagechannel') || !defined('Gmagick::IMGTYPE_COLORSEPARATIONMATTE')) {
            return;
        }
        $index = $this->gmagick->getimageindex();
        try {
            for ($i = 0, $count = $this->gmagick->getnumberimages(); $i < $count; $i++) {
                $this->gmagick->setimageindex($i);
                if ($this->gmagick->getimagecolorspace() !== \Gmagick::COLORSPACE_CMYK) {
                    continue;
                }
                $frame = $this->gmagick->getimage();
                try {
                    if (self::hasCMYKFrameAlphaChannel($frame)) {
                        $this->removeAlphaChannelFromCMYKFrame($frame);
                    }
                } finally {
                    $frame->destroy();
                }
            }
        } finally {
            $this->gmagick->setimageindex($index);
        }
    }

    /**
     * @throws \GmagickException
     *
     * @return bool
     */
    private static function hasCMYKFrameAlphaChannel(\Gmagick $frame)
    {
        $pixel = $frame->getimage();
        try {
            $pixel->cropimage(1, 1, 0, 0);
            $type = $pixel->getimagetype();
            if ($type !== \Gmagick::IMGTYPE_COLORSEPARATIONMATTE) {
                // GraphicsMagick does not report the alpha channel of the images without black
                $pixel->negateimage(false, \Gmagick::CHANNEL_BLACK);
                $type = $pixel->getimagetype();
            }

            return $type === \Gmagick::IMGTYPE_COLORSEPARATIONMATTE;
        } finally {
            $pixel->destroy();
        }
    }

    /**
     * Removes the alpha channel from the current frame.
     *
     * @param \Gmagick $frame a copy of the current frame
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function removeAlphaChannelFromCMYKFrame(\Gmagick $frame)
    {
        $copies = [];
        try {
            $flattened = $copies[] = new \Gmagick();
            $flattened->newimage($frame->getimagewidth(), $frame->getimageheight(), '#ffffff');
            $flattened->setimagecolorspace(\Gmagick::COLORSPACE_CMYK);
            // GraphicsMagick clears the black channel when it blends CMYK images that have an alpha channel
            $flattened->compositeimage($frame, \Gmagick::COMPOSITE_OVER, 0, 0);
            $black = $copies[] = $frame->getimage();
            $black->separateimagechannel(\Gmagick::CHANNEL_BLACK);
            $alpha = $copies[] = $frame->getimage();
            $alpha->separateimagechannel(\Gmagick::CHANNEL_MATTE);
            $alpha->negateimage(false, \Gmagick::CHANNEL_ALL);
            $black->compositeimage($alpha, \Gmagick::COMPOSITE_MULTIPLY, 0, 0);
            $flattened->compositeimage($black, \Gmagick::COMPOSITE_COPYBLACK, 0, 0);
            // Separating a channel is the only way to drop the alpha channel keeping the color profile and the other properties of the image
            $this->gmagick->separateimagechannel(\Gmagick::CHANNEL_CYAN);
            $this->gmagick->setimagecolorspace(\Gmagick::COLORSPACE_CMYK);
            $this->gmagick->compositeimage($flattened, \Gmagick::COMPOSITE_COPY, 0, 0);
        } finally {
            foreach ($copies as $copy) {
                $copy->destroy();
            }
        }
    }

    /**
     * @return array<string, int>
     */
    private static function getColorspaceMapping()
    {
        if (self::$colorspaceMapping === null) {
            $csm = [
                PaletteInterface::PALETTE_CMYK => \Gmagick::COLORSPACE_CMYK,
                PaletteInterface::PALETTE_RGB => \Gmagick::COLORSPACE_RGB,
            ];
            if (defined('Gmagick::COLORSPACE_GRAY')) {
                $csm[PaletteInterface::PALETTE_GRAYSCALE] = \Gmagick::COLORSPACE_GRAY;
            }
            self::$colorspaceMapping = $csm;
        }

        return self::$colorspaceMapping;
    }

    /**
     * @param int|null $initialKey the key of the initially selected layer
     *
     * @throws \Imagine\Exception\RuntimeException if the class factory does not create the layers of this driver
     *
     * @return \Imagine\Gmagick\Layers
     */
    private function createLayers($initialKey = null)
    {
        $layers = $this->getClassFactory()->createLayers(ClassFactoryInterface::HANDLE_GMAGICK, $this, $initialKey);
        if (!$layers instanceof Layers) {
            throw new RuntimeException(sprintf('The layers of %s must be instances of %s, %s created', __CLASS__, Layers::class, get_class($layers)));
        }

        return $layers;
    }
}
