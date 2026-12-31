<?php

namespace Imagine\Driver;

use Imagine\Image\Palette\PaletteInterface;

/**
 * Provide information and features supported by a graphics driver.
 *
 * @since 1.3.0
 */
interface Info
{
    /**
     * Affected functions: Imagine\Image\ImageInterface::profile(), Imagine\Image\ImageInterface::usePalette().
     *
     * @var int
     */
    public const FEATURE_COLORPROFILES = 1;

    /**
     * Affected functions: Imagine\Image\ImageInterface::usePalette(), opening images with particular colorspaces.
     *
     * See also the requirePaletteSupport/isPaletteSupported driver info methods.
     *
     * @var int
     */
    public const FEATURE_COLORSPACECONVERSION = 2;

    /**
     * Affected functions: Imagine\Effects\EffectsInterface::grayscale().
     *
     * @var int
     */
    public const FEATURE_GRAYSCALEEFFECT = 3;

    /**
     * Affected functions: Imagine\Image\LayersInterface::coalesce().
     *
     * See also the FEATURE_MULTIPLELAYERS feature
     *
     * @var int
     */
    public const FEATURE_COALESCELAYERS = 4;

    /**
     * Affected functions: Imagine\Effects\EffectsInterface::negative().
     *
     * @var int
     */
    public const FEATURE_NEGATEIMAGE = 5;

    /**
     * Affected functions: Imagine\Effects\EffectsInterface::colorize().
     *
     * @var int
     */
    public const FEATURE_COLORIZEIMAGE = 6;

    /**
     * Affected functions: Imagine\Effects\EffectsInterface::sharpen().
     *
     * @var int
     */
    public const FEATURE_SHARPENIMAGE = 7;

    /**
     * Affected functions: Imagine\Effects\EffectsInterface::convolve().
     *
     * @var int
     */
    public const FEATURE_CONVOLVEIMAGE = 8;

    /**
     * Affected functions: Imagine\Draw\DrawerInterface::text() and Imagine\Image\FontInterface::box().
     *
     * @var int
     */
    public const FEATURE_TEXTFUNCTIONS = 9;

    /**
     * Affected functions: Imagine\Image\LayersInterface methods that would create more that 1 layer or 0 layers.
     *
     * @var int
     */
    public const FEATURE_MULTIPLELAYERS = 10;

    /**
     * Affected functions: none at the moment.
     *
     * @var int
     */
    public const FEATURE_CUSTOMRESOLUTION = 11;

    /**
     * Affected functions: Imagine\Image\ImageInterface::get(), Imagine\Image\ImageInterface::save(), Imagine\Image\ImageInterface::show().
     *
     * @var int
     */
    public const FEATURE_EXPORTWITHCUSTOMRESOLUTION = 12;

    /**
     * Affected functions: Imagine\Draw\DrawerInterface::chord() with $fill == true.
     *
     * @var int
     */
    public const FEATURE_DRAWFILLEDCHORDSCORRECTLY = 13;

    /**
     * Affected functions: Imagine\Draw\DrawerInterface::circle() with $fill == false and $thickness > 1.
     *
     * @var int
     */
    public const FEATURE_DRAWUNFILLEDCIRCLESWITHTICHKESSCORRECTLY = 14;

    /**
     * Affected functions: Imagine\Draw\DrawerInterface::ellipse() with $fill == false and $thickness > 1.
     *
     * @var int
     */
    public const FEATURE_DRAWUNFILLEDELLIPSESWITHTICHKESSCORRECTLY = 15;

    /**
     * Affected functions: Imagine\Image\ImageInterface::getColorAt() when the palette is CMYK.
     *
     * @var int
     */
    public const FEATURE_GETCMYKCOLORSCORRECTLY = 16;

    /**
     * Affected functions: any that uses colors with an alpha channel, except the creation of images.
     *
     * @var int
     */
    public const FEATURE_TRANSPARENCY = 17;

    /**
     * Affected functions: Imagine\Image\ImageInterface::rotate(), Imagine\Filter\Basic\Rotate.
     *
     * @var int
     */
    public const FEATURE_ROTATEIMAGEWITHCORRECTSIZE = 18;

    /**
     * Affected functions: Imagine\Image\ImageInterface::get(), Imagine\Image\ImageInterface::save(), Imagine\Image\ImageInterface::show().
     *
     * @var int
     */
    public const FEATURE_EXPORTWITHCUSTOMJPEGSAMPLINGFACTORS = 19;

    /**
     * Adding frames to a image with no previously loaded layers works.
     *
     * @var int
     */
    public const FEATURE_ADDLAYERSTOEMPTYIMAGE = 20;

    /**
     * Affected functions: Imagine\Image\ImagineInterface::open(), Imagine\Image\ImagineInterface::load(), Imagine\Image\ImagineInterface::read().
     *
     * @var int
     */
    public const FEATURE_DETECTGRAYCOLORSPACE = 21;

    /**
     * Get the Info instance for a specific driver.
     *
     * @param bool $required when the driver is not available: if FALSE the function returns NULL, if TRUE the driver throws a \Imagine\Exception\NotSupportedException
     *
     * @throws \Imagine\Exception\NotSupportedException if $required is TRUE and the driver is not available
     *
     * @return ($required is true ? static : static|null) return NULL if the driver is not available and $required is FALSE
     */
    public static function get($required = true);

    /**
     * Check if the current driver/engine version combination is supported.
     *
     * @throws \Imagine\Exception\NotSupportedException if the version combination is not supported
     *
     * @return void
     */
    public function checkVersionIsSupported();

    /**
     * Get the version of the driver.
     * For example:
     * - for GD: it's the version of PHP
     * - for gmagick: it's the version of the gmagick PHP extension
     * - for imagick: it's the version of the imagick PHP extension.
     *
     * @param bool $raw if false the result will be in the format <major>.<minor>.<patch>, if TRUE the result will be the raw version
     *
     * @return string
     */
    public function getDriverVersion($raw = false);

    /**
     * Get the version of the library used by the driver.
     * For example:
     * - for GD: it's the version of libgd
     * - for gmagick: it's the version of the GraphicsMagick
     * - for imagick: it's the version of the ImageMagick.
     *
     * @param bool $raw if false the result will be in the format <major>.<minor>.<patch>, if TRUE the result will be the raw version
     *
     * @return string
     */
    public function getEngineVersion($raw = false);

    /**
     * Check if the driver the features requested.
     *
     * @param int|int[] $features The features to be checked (see the Info::FEATURE_... constants)
     *
     * @return bool returns TRUE if the driver supports all the specified features, FALSE otherwise
     */
    public function hasFeature($features);

    /**
     * Check if the driver has the features requested.
     *
     * @param int|int[] $features The features to be checked (see the Info::FEATURE_... constants)
     *
     * @throws \Imagine\Exception\NotSupportedException if any of the requested features is not supported
     *
     * @return void
     */
    public function requireFeature($features);

    /**
     * Get the list of the file formats that the driver may be able to read and write.
     * To be sure that a format can be read or written, use isFormatReadable() and isFormatWritable().
     *
     * @return \Imagine\Image\FormatList
     */
    public function getSupportedFormats();

    /**
     * Check if a format is among the ones that the driver may be able to read and write.
     * To be sure that the format can be read or written, use isFormatReadable() and isFormatWritable().
     *
     * @param \Imagine\Image\Format|string $format
     *
     * @return bool
     */
    public function isFormatSupported($format);

    /**
     * Check if the driver can write a format (some of the supported formats may be read-only).
     *
     * @param \Imagine\Image\Format|string $format
     *
     * @return bool
     *
     * @since 1.7.0
     */
    public function isFormatWritable($format);

    /**
     * Check if the driver can read a format (the graphics library may list formats that it can't actually read).
     *
     * @param \Imagine\Image\Format|string $format
     *
     * @return bool
     *
     * @since 1.7.0
     */
    public function isFormatReadable($format);

    /**
     * Check if a palette is supported.
     *
     *
     * @throws \Imagine\Exception\NotSupportedException if the palette is not supported
     *
     * @return void
     */
    public function requirePaletteSupport(PaletteInterface $palette);

    /**
     * Check if a palette is supported.
     *
     *
     * @return bool
     */
    public function isPaletteSupported(PaletteInterface $palette);
}
