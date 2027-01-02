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
use Imagine\Image\AbstractImage;
use Imagine\Image\BoxInterface;
use Imagine\Image\Fill\FillInterface;
use Imagine\Image\Fill\Gradient\Horizontal;
use Imagine\Image\Fill\Gradient\Linear;
use Imagine\Image\Fill\Gradient\Vertical;
use Imagine\Image\Format;
use Imagine\Image\ImageInterface;
use Imagine\Image\Metadata\MetadataBag;
use Imagine\Image\Palette\CMYK;
use Imagine\Image\Palette\Color\CMYK as CMYKColor;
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
 * Image implementation using the Imagick PHP extension.
 *
 * @phpstan-import-type SaveOptions from \Imagine\Image\ManipulatorInterface
 */
final class Image extends AbstractImage implements InfoProvider
{
    /**
     * @var \Imagick
     */
    private $imagick;

    /**
     * @var \Imagine\Imagick\Layers|null
     */
    private $layers;

    /**
     * @var \Imagine\Image\Palette\PaletteInterface
     */
    private $palette;

    /**
     * @var array<string, int>
     */
    private static $colorspaceMapping = [
        PaletteInterface::PALETTE_CMYK => \Imagick::COLORSPACE_CMYK,
        PaletteInterface::PALETTE_RGB => \Imagick::COLORSPACE_RGB,
        PaletteInterface::PALETTE_GRAYSCALE => \Imagick::COLORSPACE_GRAY,
    ];

    /**
     * @var \Imagine\Image\Palette\RGB|null
     */
    private static $rgbPalette = null;

    /**
     * @var \Imagine\Image\Palette\CMYK|null
     */
    private static $cmykPalette = null;

    /**
     * @var bool|null
     */
    private static $writesWrongPNGTransparency = null;

    /**
     * Constructs a new Image instance.
     */
    public function __construct(\Imagick $imagick, PaletteInterface $palette, MetadataBag $metadata)
    {
        $this->metadata = $metadata;
        $this->imagick = $imagick;
        if ($imagick->getNumberImages() > 1 && $this->isCanvasCleared($imagick)) {
            // The still image of these animations is the first frame: that's the one to be edited
            $imagick->setIteratorIndex(0);
        }
        if (static::getDriverInfo()->hasFeature(DriverInfo::FEATURE_COLORSPACECONVERSION)) {
            $this->setColorspace($palette);
        }
        $this->palette = $palette;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\AbstractImage::__clone()
     */
    public function __clone()
    {
        // At this point we still share the Imagick instance and the layers with the original image
        $this->mergeLayers();
        $layersKey = $this->layers === null ? null : $this->layers->key();
        $this->layers = null;
        parent::__clone();
        if ($this->imagick instanceof \Imagick) {
            $this->imagick = $this->cloneImagick();
        }
        $this->palette = clone $this->palette;
        if ($layersKey !== null) {
            $this->layers = $this->createLayers($layersKey);
        }
    }

    /**
     * Destroys allocated imagick resources.
     */
    public function __destruct()
    {
        if ($this->imagick instanceof \Imagick) {
            $this->imagick->clear();
            $this->imagick->destroy();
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
     * Returns the underlying \Imagick instance.
     *
     * @return \Imagick
     */
    public function getImagick()
    {
        $this->detachLayers();

        return $this->imagick;
    }

    /**
     * Replaces the underlying \Imagick instance, invalidating the cached
     * layers (if any) since they wrap the replaced instance.
     *
     *
     * @return void
     */
    private function setImagick(\Imagick $imagick)
    {
        if ($imagick !== $this->imagick) {
            $this->imagick = $imagick;
            $this->layers = null;
        }
    }

    /**
     * Reduce the frames of a coalesced animation to the area that changes from the previous frame, if it's possible.
     *
     *
     * @throws \ImagickException
     *
     * @return \Imagick
     */
    private function deconstructFrames(\Imagick $imagick)
    {
        // deconstructImages() doesn't consider that the canvas may be cleared before the next frame:
        // it would remove from that frame the parts that don't change
        if (!$this->isCanvasCleared($imagick)) {
            $deconstructed = $imagick->deconstructImages();
            if ($deconstructed->getNumberImages() === $imagick->getNumberImages() || $this->restoreDelayOfRepeatedFrames($imagick, $deconstructed)) {
                return $deconstructed;
            }
            $deconstructed->clear();
            $deconstructed->destroy();
            $imagick->setIteratorIndex(0);

            return $imagick;
        }
        // Complete frames don't need what the previous ones left on the canvas
        foreach ($imagick as $frame) {
            $frame->setImageDispose(\Imagick::DISPOSE_BACKGROUND);
        }
        $imagick->setIteratorIndex(0);

        return $imagick;
    }

    /**
     * ImageMagick may drop the frames identical to the previous one when deconstructing, without keeping their delay: add it to the frames that stay on screen.
     *
     * @param \Imagick $frames the frames before deconstructing them
     *
     * @throws \ImagickException
     *
     * @return bool FALSE if we can't tell which frames have been dropped
     */
    private function restoreDelayOfRepeatedFrames(\Imagick $frames, \Imagick $deconstructed)
    {
        $numFrames = $frames->getNumberImages();
        $frames->setIteratorIndex(0);
        $previous = $frames->getImage();
        // For every frame that's still there: the delay of the dropped frames that followed it
        $extraDelays = [0];
        for ($index = 1; $index < $numFrames; $index++) {
            $frames->setIteratorIndex($index);
            $pair = $previous;
            $previous = $frames->getImage();
            $pair->addImage($previous);
            // Let's ask ImageMagick itself, so that we are sure to use its same criteria
            $deconstructedPair = $pair->deconstructImages();
            if ($deconstructedPair->getNumberImages() === 1) {
                $extraDelays[count($extraDelays) - 1] += $frames->getImageDelay();
            } else {
                $extraDelays[] = 0;
            }
            $deconstructedPair->clear();
            $deconstructedPair->destroy();
            $pair->clear();
            $pair->destroy();
        }
        $previous->clear();
        $previous->destroy();
        if (count($extraDelays) !== $deconstructed->getNumberImages()) {
            return false;
        }
        $originalIndex = $deconstructed->getIteratorIndex();
        foreach ($extraDelays as $index => $extraDelay) {
            if ($extraDelay !== 0) {
                $deconstructed->setIteratorIndex($index);
                $deconstructed->setImageDelay($deconstructed->getImageDelay() + $extraDelay);
            }
        }
        $deconstructed->setIteratorIndex($originalIndex);

        return true;
    }

    /**
     * Check if (a part of) the canvas is cleared between the frames of an animation.
     *
     *
     * @throws \ImagickException
     *
     * @return bool
     */
    private function isCanvasCleared(\Imagick $imagick)
    {
        $index = $imagick->getIteratorIndex();
        $result = false;
        foreach ($imagick as $frame) {
            if (in_array($frame->getImageDispose(), [\Imagick::DISPOSE_BACKGROUND, \Imagick::DISPOSE_PREVIOUS], true)) {
                $result = true;
                break;
            }
        }
        $imagick->setIteratorIndex($index);

        return $result;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::copy()
     */
    public function copy()
    {
        try {
            return clone $this;
        } catch (\ImagickException $e) {
            throw new RuntimeException('Copy operation failed', $e->getCode(), $e);
        }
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
            $this->applyToEveryFrame(static function (\Imagick $frame) use ($start, $size) {
                // ImageMagick crops relative to the page: an image with a page offset would be cropped at the wrong position
                $frame->setImagePage(0, 0, 0, 0);
                $frame->cropImage($size->getWidth(), $size->getHeight(), $start->getX(), $start->getY());
                // Reset canvas for gif format
                $frame->setImagePage(0, 0, 0, 0);
            });
        } catch (\ImagickException $e) {
            throw new RuntimeException('Crop operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Apply an operation to the image, or to each one of its frames if it has more than one.
     *
     * @param callable(\Imagick): void $operation
     *
     * @throws \ImagickException
     *
     * @return void
     */
    private function applyToEveryFrame(callable $operation)
    {
        $this->detachLayers();
        if ($this->layers()->count() < 2) {
            $operation($this->imagick);

            return;
        }
        // The frames may be smaller than the image, and placed at an offset
        $this->setImagick($this->imagick->coalesceImages());
        foreach ($this->imagick as $frame) {
            $operation($frame);
        }
        $this->setImagick($this->deconstructFrames($this->imagick));
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::flipHorizontally()
     */
    public function flipHorizontally()
    {
        try {
            $this->applyToEveryFrame(static function (\Imagick $frame) {
                $frame->flopImage();
            });
        } catch (\ImagickException $e) {
            throw new RuntimeException('Horizontal Flip operation failed', $e->getCode(), $e);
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
            $this->applyToEveryFrame(static function (\Imagick $frame) {
                $frame->flipImage();
            });
        } catch (\ImagickException $e) {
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
            $originalImageIndex = $this->imagick->getIteratorIndex();
            foreach ($this->imagick as $frame) {
                try {
                    $this->profileFrame($frame, $this->palette->profile());
                } catch (\Exception $e) {
                    // here we discard setting the profile as the previous incorporated profile
                    // is corrupted, let's now strip the image
                }
                $frame->stripImage();
            }
            $this->imagick->setIteratorIndex($originalImageIndex);
        } catch (\ImagickException $e) {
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
            throw new InvalidArgumentException(sprintf('Imagick\Image can only paste() Imagick\Image instances, %s given', get_class($image)));
        }
        $this->detachLayers();
        $image->mergeLayers();

        $alpha = (int) round($alpha);
        if ($alpha < 0 || $alpha > 100) {
            throw new InvalidArgumentException(sprintf('The %1$s argument can range from %2$d to %3$d, but you specified %4$d.', '$alpha', 0, 100, $alpha));
        }

        if ($alpha === 100) {
            $pasteMe = $this->getImagickToPaste($image);
        } elseif ($alpha > 0) {
            $pasteMe = $this->getImagickToPaste($image);
            if ($pasteMe === $image->imagick) {
                $pasteMe = $image->cloneImagick();
            }
            // Scale the existing per-pixel alpha by the opacity factor instead of
            // overwriting it. setImageAlpha()/setImageOpacity() set every pixel's
            // alpha to the same value, so transparent areas of $image become a
            // semi-opaque rectangle - a "black box" painted over the destination.
            // Multiplying the alpha channel keeps fully-transparent pixels
            // transparent while still fading the opaque ones.
            $pasteMe->setImageAlphaChannel(\Imagick::ALPHACHANNEL_ACTIVATE);
            $pasteMe->evaluateImage(\Imagick::EVALUATE_MULTIPLY, $alpha / 100, \Imagick::CHANNEL_ALPHA);
        } else {
            $pasteMe = null;
        }
        if ($pasteMe !== null) {
            try {
                $this->imagick->compositeImage($pasteMe, \Imagick::COMPOSITE_DEFAULT, $start->getX(), $start->getY());
                $error = null;
            } catch (\ImagickException $e) {
                $error = $e;
            }
            if ($pasteMe !== $image->imagick) {
                $pasteMe->clear();
                $pasteMe->destroy();
            }
            if ($error !== null) {
                throw new RuntimeException('Paste operation failed', $error->getCode(), $error);
            }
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
        $imagickFilter = $this->getFilter($filter);
        try {
            $this->applyToEveryFrame(static function (\Imagick $frame) use ($size, $imagickFilter) {
                $frame->resizeImage($size->getWidth(), $size->getHeight(), $imagickFilter, 1);
            });
        } catch (\ImagickException $e) {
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
        if ($background === null) {
            $background = $this->palette->color('fff');
        }

        try {
            $this->applyToEveryFrame(function (\Imagick $frame) use ($angle, $background) {
                $this->rotateFrame($frame, $angle, $background);
            });
        } catch (\ImagickException $e) {
            throw new RuntimeException('Rotate operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Rotate the current frame.
     *
     * @param int $angle
     *
     * @throws \ImagickException
     *
     * @return void
     */
    private function rotateFrame(\Imagick $frame, $angle, ColorInterface $background)
    {
        if ($frame->getImageColorspace() === \Imagick::COLORSPACE_CMYK) {
            if (!$background instanceof CMYKColor) {
                if (self::$cmykPalette === null) {
                    self::$cmykPalette = new CMYK();
                }
                $background = self::$cmykPalette->color((string) $background);
            }
            // ImageMagick doesn't fill the new areas with the right CMYK color: let's keep them transparent, and put the color behind them
            $frame->setImageMatte(true);
            $frame->rotateimage(new \ImagickPixel('transparent'), $angle);
            $frame->setImagePage(0, 0, 0, 0);
            $layer = new \Imagick();
            $layer->newImage($frame->getImageWidth(), $frame->getImageHeight(), new \ImagickPixel((string) $background));
            $layer->compositeImage($frame, \Imagick::COMPOSITE_OVER, 0, 0);
            // Copying the pixels keeps the color profile, the resolution, and the other properties of the image
            $frame->setImageMatte(false);
            $frame->compositeImage($layer, \Imagick::COMPOSITE_COPY, 0, 0);
            $layer->clear();
            $layer->destroy();
        } else {
            $pixel = $this->getColor($background);

            $frame->rotateimage($pixel, $angle);
            $frame->setImagePage(0, 0, 0, 0);

            $pixel->clear();
            $pixel->destroy();
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ManipulatorInterface::save()
     */
    public function save($path = null, array $options = [])
    {
        $path = $path === null ? $this->imagick->getImageFilename() : $path;
        if ($path === null) {
            throw new RuntimeException('You can omit save path only if image has been open from a file');
        }
        if (StreamWrapper::getScheme($path) !== '') {
            return $this->saveWithStreamWrapper($path, $options);
        }

        try {
            $writer = $this->getWriterApplyingMaxColorsOption($options, $path, static function (\Imagick $imagick) use ($path) {
                $imagick->writeImages($path, true);
            });
            $this->prepareOutput($options, $path);
            $this->writeApplyingAlphaChannelOption($options, $path, $writer);
            // A copy of the image has been written: save() without a path must still use the last path
            $this->imagick->setImageFilename($path);
            // The loops stored by the library depend on its version (nothing is done if the output is not a GIF)
            AnimatedGif::setLoopsInFile($path, $this->getAnimationLoops($options));
        } catch (\ImagickException $e) {
            throw new RuntimeException('Save operation failed', $e->getCode(), $e);
        }

        return $this;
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
                $format = $this->imagick->getImageFormat();
            }
            $data = $this->get($format, $options);
        } catch (\ImagickException $e) {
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
            $writer = $this->getWriterApplyingMaxColorsOption($options, null, static function (\Imagick $imagick) {
                return $imagick->getImagesBlob();
            });
            $this->prepareOutput($options);

            $data = $this->writeApplyingAlphaChannelOption($options, null, $writer);
            // ImageMagick doesn't report an error when it lacks the encoder of some formats (like HEIC on Windows): it returns NULL
            if (!is_string($data) || $data === '') {
                throw new RuntimeException(sprintf('Get operation failed: no data has been created for the "%s" format', $format));
            }

            // The loops stored by the library depend on its version (nothing is done if the output is not a GIF)
            return AnimatedGif::setLoops($data, $this->getAnimationLoops($options));
        } catch (\ImagickException $e) {
            throw new RuntimeException('Get operation failed', $e->getCode(), $e);
        }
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
            ImageInterface::INTERLACE_NONE => \Imagick::INTERLACE_NO,
            ImageInterface::INTERLACE_LINE => \Imagick::INTERLACE_LINE,
            ImageInterface::INTERLACE_PLANE => \Imagick::INTERLACE_PLANE,
            ImageInterface::INTERLACE_PARTITION => \Imagick::INTERLACE_PARTITION,
        ];

        if (!array_key_exists($scheme, $supportedInterlaceSchemes)) {
            throw new InvalidArgumentException('Unsupported interlace type');
        }

        $this->imagick->setInterlaceScheme($supportedInterlaceSchemes[$scheme]);

        return $this;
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
        $this->setImagick($this->applyImageOptions($this->imagick, $options, $path));

        // flatten only if image has multiple layers
        if (($options['flatten'] ?? true) === true && $this->layers()->count() > 1) {
            $this->flatten();
        }

        if (isset($options['format'])) {
            $this->imagick->setImageFormat($options['format']);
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
        $index = $this->imagick->getIteratorIndex();
        foreach ($this->imagick as $frame) {
            if ($frame->getImageOrientation() !== \Imagick::ORIENTATION_TOPLEFT) {
                $frame->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
            }
        }
        $this->imagick->setIteratorIndex($index);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::__toString()
     */
    public function __toString()
    {
        return $this->get(Format::ID_PNG);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::draw()
     */
    public function draw()
    {
        $this->detachLayers();

        return $this->getClassFactory()->createDrawer(ClassFactoryInterface::HANDLE_IMAGICK, $this->imagick);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::effects()
     */
    public function effects()
    {
        $this->detachLayers();

        return $this->getClassFactory()->createEffects(ClassFactoryInterface::HANDLE_IMAGICK, $this->imagick);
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
            $i = $this->imagick->getIteratorIndex();
            $this->imagick->rewind();
            $width = $this->imagick->getImageWidth();
            $height = $this->imagick->getImageHeight();
            $this->imagick->setIteratorIndex($i);
        } catch (\ImagickException $e) {
            throw new RuntimeException('Could not get size', $e->getCode(), $e);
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
            throw new InvalidArgumentException('Can only apply instances of Imagine\Imagick\Image as masks');
        }

        $size = $this->getSize();
        $maskSize = $mask->getSize();

        if ($size != $maskSize) {
            throw new InvalidArgumentException(sprintf('The given mask doesn\'t match current image\'s size, Current mask\'s dimensions are %s, while image\'s dimensions are %s', $maskSize, $size));
        }
        $this->detachLayers();

        $mask = $mask->mask();
        $mask->imagick->negateImage(true);

        try {
            // The pixels that are already transparent (even partially) must not become more opaque
            if (defined('Imagick::ALPHACHANNEL_EXTRACT')) {
                $alpha = $this->imagick->getImage();
                $alpha->setImageAlphaChannel(\Imagick::ALPHACHANNEL_EXTRACT);
                $mask->imagick->compositeImage($alpha, \Imagick::COMPOSITE_MULTIPLY, 0, 0);
                $alpha->clear();
                $alpha->destroy();
            } else {
                // This keeps only the fully transparent pixels
                $mask->imagick->compositeImage($this->imagick, \Imagick::COMPOSITE_DSTIN, 0, 0);
            }
            $this->imagick->compositeImage($mask->imagick, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);

            $mask->imagick->clear();
            $mask->imagick->destroy();
        } catch (\ImagickException $e) {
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
            $mask->imagick->modulateImage(100, 0, 100);
            $mask->imagick->setImageMatte(false);
        } catch (\ImagickException $e) {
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
        try {
            if ($fill instanceof Linear && $this->canApplyFastLinear($fill)) {
                $this->applyFastLinear($fill);
            } elseif ($this->imagick->getImageColorspace() === \Imagick::COLORSPACE_CMYK) {
                $this->fillCMYK($fill);
            } else {
                $iterator = $this->imagick->getPixelIterator();
                $isGray = $this->palette->name() === PaletteInterface::PALETTE_GRAYSCALE;

                foreach ($iterator as $y => $pixels) {
                    foreach ($pixels as $x => $pixel) {
                        $color = $fill->getColor(new Point($x, $y));
                        if ($isGray) {
                            $color = self::getGrayColor($color);
                        }
                        $string = (string) $color;
                        if ($string[0] !== '#') {
                            $string = self::getRGBString($color);
                        }

                        $pixel->setColor($string);
                        $pixel->setColorValue(\Imagick::COLOR_ALPHA, ($color->getAlpha() ?? 100) / 100);
                    }

                    $iterator->syncIterator();
                }
            }
        } catch (\ImagickException $e) {
            throw new RuntimeException('Fill operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Fill a CMYK image.
     *
     * @throws \ImagickException
     *
     * @return void
     */
    private function fillCMYK(FillInterface $fill)
    {
        $size = $this->getSize();
        $width = $size->getWidth();
        $height = $size->getHeight();
        $hasAlpha = (bool) $this->imagick->getImageAlphaChannel();
        $map = $hasAlpha ? 'CMYKA' : 'CMYK';
        // The pixel iterator stores the CMYK colors as if they were RGB: we set the channels directly
        for ($y = 0; $y < $height; $y++) {
            $row = [];
            for ($x = 0; $x < $width; $x++) {
                $color = $fill->getColor(new Point($x, $y));
                $alpha = $color->getAlpha();
                if (!$color instanceof CMYKColor) {
                    if (self::$cmykPalette === null) {
                        self::$cmykPalette = new CMYK();
                    }
                    $color = self::$cmykPalette->color((string) $color);
                }
                $row[] = $color->getCyan() / 100;
                $row[] = $color->getMagenta() / 100;
                $row[] = $color->getYellow() / 100;
                $row[] = $color->getKeyline() / 100;
                if ($hasAlpha) {
                    $row[] = ($alpha ?? 100) / 100;
                }
            }
            $this->imagick->importImagePixels(0, $y, $width, 1, $map, \Imagick::PIXEL_DOUBLE, $row);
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
            $pixels = $this->imagick->getImageHistogram();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Error while fetching histogram', $e->getCode(), $e);
        }

        $image = $this;

        return array_values(array_unique(array_map(static function (\ImagickPixel $pixel) use ($image) {
            return $image->pixelToColor($pixel);
        }, $pixels)));
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Image\ImageInterface::getColorAt()
     */
    public function getColorAt(PointInterface $point)
    {
        if (!$point->in($this->getSize())) {
            throw new RuntimeException(sprintf('Error getting color at point [%s,%s]. The point must be inside the image of size [%s,%s]', $point->getX(), $point->getY(), $this->getSize()->getWidth(), $this->getSize()->getHeight()));
        }

        try {
            $pixel = $this->imagick->getImagePixelColor($point->getX(), $point->getY());
        } catch (\ImagickException $e) {
            throw new RuntimeException('Error while getting image pixel color', $e->getCode(), $e);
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
    public function pixelToColor(\ImagickPixel $pixel)
    {
        /** @var array<string, int> $colorMapping */
        static $colorMapping = [
            ColorInterface::COLOR_RED => \Imagick::COLOR_RED,
            ColorInterface::COLOR_GREEN => \Imagick::COLOR_GREEN,
            ColorInterface::COLOR_BLUE => \Imagick::COLOR_BLUE,
            ColorInterface::COLOR_CYAN => \Imagick::COLOR_CYAN,
            ColorInterface::COLOR_MAGENTA => \Imagick::COLOR_MAGENTA,
            ColorInterface::COLOR_YELLOW => \Imagick::COLOR_YELLOW,
            ColorInterface::COLOR_KEYLINE => \Imagick::COLOR_BLACK,
            // There is no gray component in \Imagick, let's use one of the RGB comp
            ColorInterface::COLOR_GRAY => \Imagick::COLOR_RED,
        ];

        $alpha = $this->palette->supportsAlpha() ? (int) round($pixel->getColorValue(\Imagick::COLOR_ALPHA) * 100) : null;
        if ($alpha) {
            $alpha = min(max($alpha, 0), 100);
        }

        $multiplier = $this->palette()->getChannelsMaxValue();

        return $this->palette->color(array_map(static function ($color) use ($multiplier, $pixel, $colorMapping) {
            if (!isset($colorMapping[$color])) {
                throw new InvalidArgumentException(sprintf('Color %s is not mapped in Imagick', $color));
            }

            return $pixel->getColorValue($colorMapping[$color]) * $multiplier;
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
     * @see \Imagine\Image\ImageInterface::usePalette()
     */
    public function usePalette(PaletteInterface $palette)
    {
        if ($this->palette->name() === $palette->name()) {
            return $this;
        }

        if (!isset(static::$colorspaceMapping[$palette->name()])) {
            throw new InvalidArgumentException(sprintf('The palette %s is not supported by Imagick driver', $palette->name()));
        }

        static::getDriverInfo()->requireFeature(DriverInfo::FEATURE_COLORSPACECONVERSION);

        try {
            $this->detachLayers();
            $originalImageIndex = $this->imagick->getIteratorIndex();
            foreach ($this->imagick as $frame) {
                if (!$palette->supportsAlpha() && $frame->getImageAlphaChannel()) {
                    // Blending the colors after the conversion would give different results
                    $this->removeAlphaChannel($frame, $this->palette);
                }
                try {
                    $hasICCProfile = (bool) $frame->getImageProfile('icc');
                } catch (\ImagickException $e) {
                    $hasICCProfile = false;
                }
                if (!$hasICCProfile) {
                    $this->profileFrame($frame, $this->palette->profile());
                }
                $this->profileFrame($frame, $palette->profile());
            }
            $this->imagick->setIteratorIndex($originalImageIndex);
            // The layers are bound to the palette
            $this->layers = null;
            $this->setColorspace($palette);
        } catch (\ImagickException $e) {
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
        $originalImageIndex = $this->imagick->getIteratorIndex();
        foreach ($this->imagick as $frame) {
            $this->profileFrame($frame, $profile);
        }
        $this->imagick->setIteratorIndex($originalImageIndex);

        return $this;
    }

    /**
     * Assign a color profile to a frame, converting its colors if it already has one.
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return void
     */
    private function profileFrame(\Imagick $frame, ProfileInterface $profile)
    {
        static::getDriverInfo()->requireFeature(DriverInfo::FEATURE_COLORPROFILES);
        try {
            $frame->profileImage('icc', $profile->data());
        } catch (\ImagickException $e) {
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
            $index = $this->imagick->getIteratorIndex();
            $this->layers->merge();
            $this->imagick->setIteratorIndex($index);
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
            $index = $this->imagick->getIteratorIndex();
            $this->layers->detach();
            $this->imagick->setIteratorIndex($index);
        }
    }

    /**
     * Get the Imagick instance to be pasted into this image: it's a new instance if the colors have to be converted to our color profile.
     *
     *
     * @return \Imagick
     */
    private function getImagickToPaste(self $image)
    {
        if ($image->palette->name() !== $this->palette->name()) {
            return $image->imagick;
        }
        $theirProfile = self::getEmbeddedColorProfile($image->imagick);
        $ourProfile = self::getEmbeddedColorProfile($this->imagick);
        if ($theirProfile === $ourProfile) {
            return $image->imagick;
        }
        $converted = null;
        try {
            // Images without a color profile are assumed to use the default one of their palette, as strip() does
            $theirData = $theirProfile === '' ? $image->palette->profile()->data() : $theirProfile;
            $ourData = $ourProfile === '' ? $this->palette->profile()->data() : $ourProfile;
            if ($theirData === $ourData) {
                return $image->imagick;
            }
            $converted = $image->imagick->getImage();
            if ($theirProfile === '') {
                $converted->profileImage('icc', $theirData);
            }
            $converted->profileImage('icc', $ourData);

            return $converted;
        } catch (\Exception $e) {
            // Color profiles can't be used (unsupported by ImageMagick, or corrupted): paste the pixels as they are
            if ($converted !== null) {
                $converted->clear();
                $converted->destroy();
            }

            return $image->imagick;
        }
    }

    /**
     * @return string empty string if the image doesn't have a color profile
     */
    private static function getEmbeddedColorProfile(\Imagick $imagick)
    {
        try {
            return (string) $imagick->getImageProfile('icc');
        } catch (\ImagickException $e) {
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
        try {
            if ($this->isCanvasCleared($this->imagick)) {
                // These frames are never visible together: merging them would show the cleared parts too
                $frames = $this->imagick->coalesceImages();
                $frames->setIteratorIndex(0);
                $this->setImagick($frames->getImage());

                return;
            }
            // @see https://github.com/mkoppanen/imagick/issues/45
            if (method_exists($this->imagick, 'mergeImageLayers') && defined('Imagick::LAYERMETHOD_UNDEFINED')) {
                $this->setImagick($this->imagick->mergeImageLayers(\Imagick::LAYERMETHOD_UNDEFINED));
            } elseif (method_exists($this->imagick, 'flattenImages')) {
                $this->setImagick($this->imagick->flattenImages());
            }
        } catch (\ImagickException $e) {
            throw new RuntimeException('Flatten operation failed', $e->getCode(), $e);
        }
    }

    /**
     * Applies options before save or output.
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     * @throws \Imagine\Exception\RuntimeException
     *
     * @return \Imagick
     */
    private function applyImageOptions(\Imagick $image, array $options, $path)
    {
        $formatInfo = $this->getOutputFormat($image, $options, $path);
        $formatID = $formatInfo === null ? '' : $formatInfo->getID();
        switch ($formatID) {
            case Format::ID_JPEG:
                if (!isset($options['jpeg_quality'])) {
                    if (isset($options['quality'])) {
                        $options['jpeg_quality'] = $options['quality'];
                    }
                }
                if (isset($options['jpeg_quality'])) {
                    $image->setimagecompressionquality($options['jpeg_quality']);
                    $image->setcompressionquality($options['jpeg_quality']);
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
            case Format::ID_PNG:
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
                    $image->setimagecompressionquality($compression);
                    $image->setcompressionquality($compression);
                }
                break;
            case Format::ID_WEBP:
                if (!isset($options['webp_quality'])) {
                    if (isset($options['quality'])) {
                        $options['webp_quality'] = $options['quality'];
                    }
                }
                if (isset($options['webp_quality'])) {
                    $image->setImageCompressionQuality($options['webp_quality']);
                }
                if (isset($options['webp_lossless'])) {
                    $image->setOption('webp:lossless', $options['webp_lossless'] ? 'true' : 'false');
                }
                break;
            case Format::ID_AVIF:
            case Format::ID_HEIC:
                if (!empty($options[$formatID . '_lossless'])) {
                    $image->setimagecompressionquality(100);
                    $image->setcompressionquality(100);
                } else {
                    if (!isset($options[$formatID . '_quality'])) {
                        if (isset($options['quality'])) {
                            $options[$formatID . '_quality'] = $options['quality'];
                        }
                    }
                    if (isset($options[$formatID . '_quality'])) {
                        $options[$formatID . '_quality'] = max(1, min(99, $options[$formatID . '_quality']));
                        $image->setimagecompressionquality($options[$formatID . '_quality']);
                        $image->setcompressionquality($options[$formatID . '_quality']);
                    }
                }
                break;
            case Format::ID_JXL:
                if (!empty($options['jxl_lossless'])) {
                    $image->setimagecompressionquality(100);
                    $image->setcompressionquality(100);
                } else {
                    if (!isset($options['jxl_quality'])) {
                        if (isset($options['quality'])) {
                            $options['jxl_quality'] = $options['quality'];
                        }
                    }
                    if (isset($options['jxl_quality'])) {
                        $options['jxl_quality'] = max(9, min(99, $options['jxl_quality']));
                        $image->setimagecompressionquality($options['jxl_quality']);
                        $image->setcompressionquality($options['jxl_quality']);
                    }
                }
                break;
        }
        if (isset($options['resolution-units']) && isset($options['resolution-x']) && isset($options['resolution-y'])) {
            if (empty($options['resampling-filter'])) {
                $filterName = ImageInterface::FILTER_UNDEFINED;
            } else {
                $filterName = $options['resampling-filter'];
            }
            $filter = $this->getFilter($filterName);
            switch ($options['resolution-units']) {
                case ImageInterface::RESOLUTION_PIXELSPERCENTIMETER:
                    $image->setImageUnits(\Imagick::RESOLUTION_PIXELSPERCENTIMETER);
                    break;
                case ImageInterface::RESOLUTION_PIXELSPERINCH:
                    $image->setImageUnits(\Imagick::RESOLUTION_PIXELSPERINCH);
                    break;
                default:
                    throw new RuntimeException('Unsupported image unit format');
            }
            $image->setImageResolution($options['resolution-x'], $options['resolution-y']);
            $image->resampleImage($options['resolution-x'], $options['resolution-y'], $filter, 0);
        }
        if (!empty($options['optimize'])) {
            try {
                $image = $image->coalesceImages();
                $optimized = $image->optimizeimagelayers();
            } catch (\ImagickException $e) {
                throw new RuntimeException('Image optimization failed', $e->getCode(), $e);
            }
            if ($optimized === false) {
                throw new RuntimeException('Image optimization failed');
            }
            if ($optimized instanceof \Imagick) {
                $image = $optimized;
            }
        }

        return $image;
    }

    /**
     * Gets the format of the image to be saved or output.
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @return \Imagine\Image\Format|null
     */
    private function getOutputFormat(\Imagick $image, array $options, $path)
    {
        if (isset($options['format'])) {
            $format = $options['format'];
        } elseif ('' !== $extension = pathinfo((string) $path, \PATHINFO_EXTENSION)) {
            $format = $extension;
        } else {
            $format = pathinfo($image->getImageFilename(), \PATHINFO_EXTENSION);
        }

        return Format::get($format);
    }

    /**
     * Wraps a writer so that it applies the max_colors option.
     *
     * @param SaveOptions $options
     * @param string|null $path
     * @param callable $writer receives the \Imagick instance to be written; its result is returned
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     *
     * @return callable it may throw a \Imagine\Exception\NotSupportedException
     */
    private function getWriterApplyingMaxColorsOption(array $options, $path, $writer)
    {
        $format = $this->getOutputFormat($this->imagick, $options, $path);
        $maxColors = static::getMaxColorsOption($options, $format);
        if ($maxColors === null || $format === null) {
            return $writer;
        }
        $formatID = $format->getID();

        return function (\Imagick $imagick) use ($maxColors, $formatID, $writer) {
            // The colors of the image in memory must not be reduced
            $reduced = clone $imagick;
            $transparentAreas = [];
            try {
                if ($formatID === Format::ID_BMP) {
                    // ImageMagick saves the palette in BMP files only if the image doesn't have the alpha channel
                    if (!$this->isOpaque($reduced)) {
                        throw new NotSupportedException('The Imagick driver can reduce the colors of BMP images only if they are fully opaque: you can remove the transparency with the alpha_channel option');
                    }
                    foreach ($reduced as $frame) {
                        $frame->setImageAlphaChannel(defined('Imagick::ALPHACHANNEL_OFF') ? \Imagick::ALPHACHANNEL_OFF : \Imagick::ALPHACHANNEL_DEACTIVATE);
                    }
                } elseif ($formatID === Format::ID_PNG) {
                    // The background color would otherwise be added to the palette
                    $excludedChunks = (string) $reduced->getOption('png:exclude-chunk');
                    $reduced->setOption('png:exclude-chunk', ($excludedChunks === '' ? '' : "{$excludedChunks},") . 'bKGD');
                }
                // ImageMagick may merge the fully transparent pixels with the semi-transparent ones:
                // we reserve a color for them, and we make them fully transparent again
                if ($formatID !== Format::ID_BMP && $maxColors > 2) {
                    $transparentAreas = $this->getFullyTransparentAreas($reduced);
                }
                $numColors = $transparentAreas === [] ? $maxColors : $maxColors - 1;
                $colorspace = $reduced->getImageColorspace();
                if ($reduced->getNumberImages() > 1) {
                    // The frames before the current one would otherwise be skipped
                    $reduced->setIteratorIndex(0);
                    $reduced->quantizeImages($numColors, $colorspace, 0, true, false);
                } else {
                    $reduced->quantizeImage($numColors, $colorspace, 0, true, false);
                }
                foreach ($transparentAreas as $index => $transparentArea) {
                    $reduced->setIteratorIndex($index);
                    $reduced->compositeImage($transparentArea, \Imagick::COMPOSITE_DSTIN, 0, 0);
                }
                $reduced->setIteratorIndex($imagick->getIteratorIndex());

                return $writer($reduced);
            } finally {
                foreach ($transparentAreas as $transparentArea) {
                    $transparentArea->clear();
                    $transparentArea->destroy();
                }
                $reduced->clear();
                $reduced->destroy();
            }
        };
    }

    /**
     * Get the frames that have fully transparent pixels, with the other pixels made fully opaque.
     *
     *
     * @return \Imagick[] the array keys are the indexes of the frames
     */
    private function getFullyTransparentAreas(\Imagick $imagick)
    {
        $result = [];
        if (!defined('Imagick::ALPHACHANNEL_EXTRACT')) {
            return $result;
        }
        for ($index = 0, $count = $imagick->getNumberImages(); $index < $count; $index++) {
            $imagick->setIteratorIndex($index);
            if (!$imagick->getImageAlphaChannel()) {
                continue;
            }
            $alpha = $imagick->getImage();
            $alpha->setImageAlphaChannel(\Imagick::ALPHACHANNEL_EXTRACT);
            $alpha->thresholdImage(0);
            $range = $alpha->getImageChannelRange(\Imagick::CHANNEL_RED);
            if ($range['minima'] <= 0) {
                $area = $imagick->getImage();
                $area->compositeImage($alpha, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);
                $result[$index] = $area;
            }
            $alpha->clear();
            $alpha->destroy();
        }

        return $result;
    }

    /**
     * Writes the image, applying the alpha_channel option.
     *
     * @param SaveOptions $options
     * @param string|null $path
     * @param callable $writer receives the \Imagick instance to be written; its result is returned
     *
     * @throws \Imagine\Exception\InvalidArgumentException
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \ImagickException
     *
     * @return mixed
     */
    private function writeApplyingAlphaChannelOption(array $options, $path, $writer)
    {
        /** @var array<string, \Imagick::IMGTYPE_*> $typesWithoutAlpha */
        static $typesWithoutAlpha = [
            PaletteInterface::PALETTE_RGB => \Imagick::IMGTYPE_TRUECOLOR,
            PaletteInterface::PALETTE_GRAYSCALE => \Imagick::IMGTYPE_GRAYSCALE,
        ];

        $alphaChannel = $options['alpha_channel'] ?? ImageInterface::ALPHACHANNEL_ALWAYS;
        if (!in_array($alphaChannel, [ImageInterface::ALPHACHANNEL_ALWAYS, ImageInterface::ALPHACHANNEL_NEVER, ImageInterface::ALPHACHANNEL_AUTO], true)) {
            throw new InvalidArgumentException('alpha_channel option should be one of the ImageInterface::ALPHACHANNEL_... constants');
        }
        $paletteName = $this->palette->name();
        // Frames of animations may rely on transparency to show the previous frames
        $isAnimation = ($options['animated'] ?? false) === true;
        $removeAlpha = $alphaChannel !== ImageInterface::ALPHACHANNEL_ALWAYS && !$isAnimation && isset($typesWithoutAlpha[$paletteName]);
        $isOpaque = $removeAlpha && $this->isOpaque();
        if ($removeAlpha && !$isOpaque) {
            if ($alphaChannel === ImageInterface::ALPHACHANNEL_AUTO) {
                $removeAlpha = false;
            } elseif (!defined('Imagick::ALPHACHANNEL_REMOVE')) {
                throw new NotSupportedException('Saving images with transparency without the alpha channel requires ImageMagick version 6.7.5 or higher');
            }
        }
        // ImageMagick may change the image it writes (for example when the format can't store its colors): let's write a copy
        $imagick = clone $this->imagick;
        try {
            if ($removeAlpha) {
                if (!$isOpaque) {
                    $background = new \ImagickPixel('white');
                    foreach ($imagick as $frame) {
                        $frame->setImageBackgroundColor($background);
                        $frame->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
                    }
                    $imagick->setIteratorIndex($this->imagick->getIteratorIndex());
                }
                $imagick->setType($typesWithoutAlpha[$paletteName]);
            }
            if ($this->isPNGTransparencyWrittenWrong($imagick, $options, $path)) {
                $imagick->setOption('png:color-type', '4');
            }

            return $writer($imagick);
        } finally {
            $imagick->clear();
            $imagick->destroy();
        }
    }

    /**
     * ImageMagick 7 without HDRI may write a wrong transparent color in the PNG files of gray images.
     *
     * @see https://github.com/ImageMagick/ImageMagick/issues/9416
     *
     * @param SaveOptions $options
     * @param string|null $path
     *
     * @throws \ImagickException
     *
     * @return bool
     */
    private function isPNGTransparencyWrittenWrong(\Imagick $imagick, array $options, $path)
    {
        if (self::$writesWrongPNGTransparency === null) {
            self::$writesWrongPNGTransparency = version_compare(static::getDriverInfo()->getEngineVersion(), '7') >= 0 && stripos(\Imagick::getVersion()['versionString'], 'HDRI') === false;
        }
        if (!self::$writesWrongPNGTransparency) {
            return false;
        }
        $format = $this->getOutputFormat($imagick, $options, $path);

        return $format !== null && $format->getID() === Format::ID_PNG && $imagick->identifyImageType() === \Imagick::IMGTYPE_GRAYSCALEALPHA && !$this->isOpaque($imagick);
    }

    /**
     * Checks whether every pixel of every frame is opaque.
     *
     * @param \Imagick|null $imagick the image to be checked (the one of this instance if not specified)
     *
     * @throws \ImagickException
     *
     * @return bool
     */
    private function isOpaque($imagick = null)
    {
        if ($imagick === null) {
            $imagick = $this->imagick;
        }
        $result = true;
        $originalImageIndex = $imagick->getIteratorIndex();
        foreach ($imagick as $frame) {
            if (!$frame->getImageAlphaChannel()) {
                continue;
            }
            // We don't rely on the scale of the range: we use it only to check that
            // every pixel has the same alpha, then we look at the first pixel.
            $range = $frame->getImageChannelRange(\Imagick::CHANNEL_ALPHA);
            if ($range['minima'] != $range['maxima'] || $frame->getImagePixelColor(0, 0)->getColorValue(\Imagick::COLOR_ALPHA) < 0.99999) {
                $result = false;
                break;
            }
        }
        $imagick->setIteratorIndex($originalImageIndex);

        return $result;
    }

    /**
     * Gets specifically formatted color string from Color instance.
     *
     *
     * @return \ImagickPixel
     */
    private function getColor(ColorInterface $color)
    {
        $pixel = new \ImagickPixel($this->getColorString($color));
        $pixel->setColorValue(\Imagick::COLOR_ALPHA, ($color->getAlpha() ?? 100) / 100);

        return $pixel;
    }

    /**
     * Get the representation of a color to be used on the current frame.
     *
     * @return string
     */
    private function getColorString(ColorInterface $color)
    {
        if ($this->palette->name() === PaletteInterface::PALETTE_GRAYSCALE) {
            return (string) self::getGrayColor($color);
        }

        return $this->imagick->getImageColorspace() === \Imagick::COLORSPACE_CMYK ? (string) $color : self::getRGBString($color);
    }

    /**
     * Get the #rrggbb representation of a color (some ImageMagick versions turn the CMYK colors used on other images into wrong colors).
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
     * Checks whether a fill can be performed with a gradient generated by ImageMagick.
     *
     *
     * @return bool
     */
    private function canApplyFastLinear(Linear $fill)
    {
        // Other linear gradients may measure the distance in their own way
        if (!$fill instanceof Horizontal && !$fill instanceof Vertical) {
            return false;
        }
        // ImageMagick 6 generates the gradients in RGB: composing them over CMYK images gives wrong colors
        if ($this->imagick->getImageColorspace() === \Imagick::COLORSPACE_CMYK && version_compare(static::getDriverInfo()->getEngineVersion(), '7') < 0) {
            return false;
        }
        $length = $fill->getLength();

        return is_numeric($length) && $length >= 1 && (int) $length == $length && $fill->getStart()->isOpaque() && $fill->getEnd()->isOpaque();
    }

    /**
     * Performs optimized gradient fill for opaque horizontal and vertical gradients.
     *
     *
     * @return void
     */
    private function applyFastLinear(Linear $fill)
    {
        $size = $this->getSize();
        $isHorizontal = $fill instanceof Horizontal;
        $available = $isHorizontal ? $size->getWidth() : $size->getHeight();
        // The end color is reached after $length pixels: the gradient takes one more pixel
        $span = min((int) $fill->getLength() + 1, $available);
        $last = $fill->getColor($isHorizontal ? new Point($span - 1, 0) : new Point(0, $span - 1));
        if ($span < $available) {
            // The pixels after the gradient have the end color
            $this->compositePseudoImage($size->getWidth(), $size->getHeight(), sprintf('xc:%s', $this->getColorString($fill->getEnd())));
        }
        $gradient = sprintf('gradient:%s-%s', $this->getColorString($fill->getStart()), $this->getColorString($last));
        if ($isHorizontal) {
            // The gradient goes from top to bottom: rotate it counterclockwise, so that it starts from the left
            $this->compositePseudoImage($size->getHeight(), $span, $gradient, -90);
        } else {
            $this->compositePseudoImage($size->getWidth(), $span, $gradient);
        }
    }

    /**
     * Draw an image generated by ImageMagick over the top left corner of this image.
     *
     * @param int $columns
     * @param int $rows
     * @param string $pseudoImage
     * @param int $rotation the degrees to rotate the generated image by
     *
     * @throws \ImagickException
     *
     * @return void
     */
    private function compositePseudoImage($columns, $rows, $pseudoImage, $rotation = 0)
    {
        $imagick = new \Imagick();
        $imagick->newPseudoImage($columns, $rows, $pseudoImage);
        if ($rotation !== 0) {
            $imagick->rotateImage(new \ImagickPixel(), $rotation);
            $imagick->setImagePage(0, 0, 0, 0);
        }
        $this->imagick->compositeImage($imagick, \Imagick::COMPOSITE_OVER, 0, 0);
        $imagick->clear();
        $imagick->destroy();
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
        $typeMapping = [
            // We use Matte variants to preserve alpha
            //
            // (the IMGTYPE_...ALPHA constants are only available since ImageMagick 7 and Imagick 3.4.3, previously they were named
            // IMGTYPE_...MATTE but in some combinations of different Imagick and ImageMagick versions none of them are avaiable at all,
            // so we found no other way to fix it as to hard code the values here)
            PaletteInterface::PALETTE_RGB => defined('\Imagick::IMGTYPE_TRUECOLORALPHA') ? \Imagick::IMGTYPE_TRUECOLORALPHA : (defined('\Imagick::IMGTYPE_TRUECOLORMATTE') ? \Imagick::IMGTYPE_TRUECOLORMATTE : 7),
            PaletteInterface::PALETTE_GRAYSCALE => defined('\Imagick::IMGTYPE_GRAYSCALEALPHA') ? \Imagick::IMGTYPE_GRAYSCALEALPHA : (defined('\Imagick::IMGTYPE_GRAYSCALEMATTE') ? \Imagick::IMGTYPE_GRAYSCALEMATTE : 3),
            // The CMYK palette has no alpha, and with a TrueColor type ImageMagick would save the images as RGB
            PaletteInterface::PALETTE_CMYK => \Imagick::IMGTYPE_COLORSEPARATION,
        ];

        if (!isset(static::$colorspaceMapping[$palette->name()])) {
            throw new InvalidArgumentException(sprintf('The palette %s is not supported by Imagick driver', $palette->name()));
        }

        $this->imagick->setType($typeMapping[$palette->name()]);
        $this->imagick->setColorspace(static::$colorspaceMapping[$palette->name()]);
        if ($this->imagick->getnumberimages() > 0 && defined('Imagick::ALPHACHANNEL_SET')) {
            $originalImageIndex = $this->imagick->getiteratorindex();
            foreach ($this->imagick as $frame) {
                if ($palette->supportsAlpha()) {
                    $frame->setimagealphachannel(\Imagick::ALPHACHANNEL_SET);
                } elseif ($frame->getImageAlphaChannel()) {
                    $this->removeAlphaChannel($frame, $palette);
                }
            }
            $this->imagick->setiteratorindex($originalImageIndex);
        }
        $this->palette = $palette;
    }

    /**
     * Removes the alpha channel from the current frame, as if the image were on a white sheet.
     *
     * @return void
     */
    private function removeAlphaChannel(\Imagick $frame, PaletteInterface $palette)
    {
        // When ImageMagick removes the alpha channel it alters the colors of the CMYK images: let's put a white layer behind the image
        $layer = new \Imagick();
        $layer->newImage($frame->getImageWidth(), $frame->getImageHeight(), new \ImagickPixel((string) $palette->color('fff')));
        $layer->compositeImage($frame, \Imagick::COMPOSITE_OVER, 0, 0);
        // Copying the pixels keeps the color profile, the resolution, and the other properties of the image
        $frame->setImageMatte(false);
        $frame->compositeImage($layer, \Imagick::COMPOSITE_COPY, 0, 0);
        $layer->clear();
        $layer->destroy();
    }

    /**
     * Returns the Imagick filter that corresponds to an Imagine filter.
     *
     * @param string $filter One of the ImageInterface::FILTER_... constants
     *
     * @throws \Imagine\Exception\InvalidArgumentException if the filter is unsupported
     *
     * @return int One of the \Imagick::FILTER_... constants
     */
    private function getFilter($filter = ImageInterface::FILTER_UNDEFINED)
    {
        /** @var array<string, int>|null $supportedFilters */
        static $supportedFilters = null;
        if ($supportedFilters === null) {
            $supportedFilters = [
                ImageInterface::FILTER_UNDEFINED => \Imagick::FILTER_UNDEFINED,
                ImageInterface::FILTER_BESSEL => \Imagick::FILTER_BESSEL,
                ImageInterface::FILTER_BLACKMAN => \Imagick::FILTER_BLACKMAN,
                ImageInterface::FILTER_BOX => \Imagick::FILTER_BOX,
                ImageInterface::FILTER_CATROM => \Imagick::FILTER_CATROM,
                ImageInterface::FILTER_CUBIC => \Imagick::FILTER_CUBIC,
                ImageInterface::FILTER_GAUSSIAN => \Imagick::FILTER_GAUSSIAN,
                ImageInterface::FILTER_HANNING => \Imagick::FILTER_HANNING,
                ImageInterface::FILTER_HAMMING => \Imagick::FILTER_HAMMING,
                ImageInterface::FILTER_HERMITE => \Imagick::FILTER_HERMITE,
                ImageInterface::FILTER_LANCZOS => \Imagick::FILTER_LANCZOS,
                ImageInterface::FILTER_MITCHELL => \Imagick::FILTER_MITCHELL,
                ImageInterface::FILTER_POINT => \Imagick::FILTER_POINT,
                ImageInterface::FILTER_QUADRATIC => \Imagick::FILTER_QUADRATIC,
                ImageInterface::FILTER_SINC => \Imagick::FILTER_SINC,
                ImageInterface::FILTER_TRIANGLE => \Imagick::FILTER_TRIANGLE,
            ];
            if (defined('Imagick::FILTER_SINCFAST')) {
                $supportedFilters[ImageInterface::FILTER_SINCFAST] = \Imagick::FILTER_SINCFAST;
            }
        }
        if (!in_array($filter, static::getAllFilterValues(), true)) {
            throw new InvalidArgumentException('Unsupported filter type');
        }
        if (!array_key_exists($filter, $supportedFilters)) {
            $filter = ImageInterface::FILTER_UNDEFINED;
        }

        return $supportedFilters[$filter];
    }

    /**
     * Clone the Imagick resource of this instance.
     *
     * @throws \ImagickException
     *
     * @return \Imagick
     */
    protected function cloneImagick()
    {
        // the clone method has been deprecated in imagick 3.1.0b1.
        // we can't use phpversion('imagick') because it may return `@PACKAGE_VERSION@`
        // so, let's check if ImagickDraw has the setResolution method, which has been introduced in the same version 3.1.0b1
        if (method_exists(\ImagickDraw::class, 'setResolution')) {
            return clone $this->imagick;
        }

        return $this->imagick->clone();
    }

    /**
     * @param int|null $initialKey the key of the initially selected layer
     *
     * @throws \Imagine\Exception\RuntimeException if the class factory does not create the layers of this driver
     *
     * @return \Imagine\Imagick\Layers
     */
    private function createLayers($initialKey = null)
    {
        $layers = $this->getClassFactory()->createLayers(ClassFactoryInterface::HANDLE_IMAGICK, $this, $initialKey);
        if (!$layers instanceof Layers) {
            throw new RuntimeException(sprintf('The layers of %s must be instances of %s, %s created', __CLASS__, Layers::class, get_class($layers)));
        }

        return $layers;
    }
}
