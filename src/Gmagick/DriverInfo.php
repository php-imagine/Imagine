<?php

namespace Imagine\Gmagick;

use Imagine\Driver\AbstractInfo;
use Imagine\Exception\NotSupportedException;
use Imagine\Image\Format;
use Imagine\Image\FormatList;

/**
 * Provide information and features supported by the Gmagick graphics driver.
 *
 * @since 1.3.0
 *
 * @phpstan-consistent-constructor
 */
class DriverInfo extends AbstractInfo
{
    /**
     * @var static|\Imagine\Exception\NotSupportedException|null
     */
    private static $instance;

    /**
     * @var array<string, bool>
     */
    private $availableMethods = [];

    /**
     * @throws \Imagine\Exception\NotSupportedException
     */
    protected function __construct()
    {
        if (!class_exists(\Gmagick::class) || !extension_loaded('gmagick')) {
            throw new NotSupportedException('Gmagick driver not installed');
        }
        $m = null;
        $extensionVersion = phpversion('gmagick');
        $driverRawVersion = is_string($extensionVersion) ? $extensionVersion : '';
        $driverSemverVersion = preg_match('/^.*?(\d+\.\d+\.\d+)/', $driverRawVersion, $m) ? $m[1] : '';
        $gmagick = new \Gmagick();
        $engineVersion = $gmagick->getversion();
        if (is_array($engineVersion) && is_string($engineVersion['versionString'] ?? null)) {
            if (preg_match('/^.*?(\d+\.\d+\.\d+(-\d+)?(\s+Q\d+)?)/i', $engineVersion['versionString'], $m)) {
                $engineRawVersion = $m[1];
            } else {
                $engineRawVersion = $engineVersion['versionString'];
            }
        } else {
            $engineRawVersion = '';
        }
        $engineSemverVersion = preg_match('/^.*?(\d+\.\d+\.\d+)/', $engineRawVersion, $m) ? $m[1] : '';
        parent::__construct($driverRawVersion, $driverSemverVersion, $engineRawVersion, $engineSemverVersion);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\Info::get()
     */
    public static function get($required = true)
    {
        if (self::$instance === null) {
            try {
                self::$instance = new static();
            } catch (NotSupportedException $x) {
                self::$instance = $x;
            }
        }
        if (self::$instance instanceof self) {
            return self::$instance;
        }

        if ($required) {
            throw self::$instance;
        }

        return null;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\AbstractInfo::checkFeature()
     */
    protected function checkFeature($feature)
    {
        switch ($feature) {
            case static::FEATURE_COALESCELAYERS:
                if (!$this->isMethodAvailale('coalesceimages')) {
                    throw new NotSupportedException('The version of Gmagick extension is too old: it does not support coalescing');
                }
                break;
            case static::FEATURE_NEGATEIMAGE:
                if (!$this->isMethodAvailale('negateimage')) {
                    throw new NotSupportedException('Gmagick version 1.1.0 RC3 is required for negative effect');
                }
                break;
            case static::FEATURE_COLORIZEIMAGE:
                throw new NotSupportedException('Gmagick does not support colorize');
            case static::FEATURE_SHARPENIMAGE:
                throw new NotSupportedException('Gmagick does not support sharpen yet');
            case static::FEATURE_CONVOLVEIMAGE:
                if (!$this->isMethodAvailale('convolveimage')) {
                    throw new NotSupportedException('The version of Gmagick extension is too old: it does not support convolve (you need gmagick 2.0.1RC2 or later.');
                }
                break;
            case static::FEATURE_CUSTOMRESOLUTION:
                throw new NotSupportedException('Gmagick does not support setting custom resolutions');
            case static::FEATURE_GETCMYKCOLORSCORRECTLY:
                throw new NotSupportedException('Gmagick fails to read CMYK colors properly, see https://bugs.php.net/bug.php?id=67435');
            case static::FEATURE_ADDLAYERSTOEMPTYIMAGE:
                throw new NotSupportedException("Can't animate empty images because Gmagick is affected by bug https://bugs.php.net/bug.php?id=62309");
            case static::FEATURE_DETECTGRAYCOLORSPACE:
                throw new NotSupportedException('Gmagick does not support gray colorspace, because of the lack of image type support');
        }
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\AbstractInfo::buildSupportedFormats()
     */
    protected function buildSupportedFormats()
    {
        $supportedFormats = [];
        $gmagick = new \Gmagick();
        $magickFormats = array_map('strtolower', $gmagick->queryFormats());
        foreach (Format::getAll() as $format) {
            if (in_array($format->getID(), $magickFormats, true) || array_intersect($magickFormats, $format->getAlternativeIDs()) !== []) {
                $supportedFormats[] = $format;
            }
        }

        return new FormatList($supportedFormats);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\AbstractInfo::canWriteFormat()
     */
    protected function canWriteFormat(Format $format)
    {
        try {
            $gmagick = new \Gmagick();
            $gmagick->newimage(1, 1, '#fff');
            $gmagick->setimageformat(strtoupper($format->getID()));
            $data = $gmagick->getimageblob();
        } catch (\GmagickException $x) {
            return false;
        }

        // GraphicsMagick doesn't report an error when it lacks the encoder of some formats: it returns an empty string
        return is_string($data) && $data !== '';
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Driver\AbstractInfo::canReadFormat()
     */
    protected function canReadFormat(Format $format)
    {
        try {
            $gmagick = new \Gmagick();
            $gmagick->readimage($this->getFormatSamplePath($format));
        } catch (\GmagickException $x) {
            return false;
        }

        return true;
    }

    /**
     * @param string $methodName
     *
     * @return bool
     */
    private function isMethodAvailale($methodName)
    {
        if (!isset($this->availableMethods[$methodName])) {
            $gmagick = new \Gmagick();
            $this->availableMethods[$methodName] = method_exists($gmagick, $methodName);
        }

        return $this->availableMethods[$methodName];
    }
}
