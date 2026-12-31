<?php

namespace Imagine\Image;

use ReflectionClass;

/**
 * Represent an image format.
 *
 * @since 1.3.0
 */
class Format
{
    public const ID_AVIF = 'avif';

    public const ID_BMP = 'bmp';

    public const ID_GIF = 'gif';

    public const ID_HEIC = 'heic';

    public const ID_JP2 = 'jp2';

    public const ID_JPEG = 'jpeg';

    public const ID_JXL = 'jxl';

    public const ID_PDF = 'pdf';

    public const ID_PNG = 'png';

    public const ID_TIFF = 'tiff';

    public const ID_WBMP = 'wbmp';

    public const ID_WEBP = 'webp';

    public const ID_XBM = 'xbm';

    /**
     * @var \Imagine\Image\FormatList|null
     */
    private static $all = null;

    /**
     * @var string
     */
    private $id;

    /**
     * @var string
     */
    private $mimeType;

    /**
     * @var string
     */
    private $canonicalFileExtension;

    /**
     * @var string[]
     */
    private $alternativeIDs;

    /**
     * @param string $id
     * @param string $mimeType
     * @param string $canonicalFileExtension
     * @param string[] $alternativeIDs
     */
    final private function __construct($id, $mimeType, $canonicalFileExtension, $alternativeIDs = [])
    {
        $this->id = $id;
        $this->mimeType = $mimeType;
        $this->canonicalFileExtension = $canonicalFileExtension;
        $this->alternativeIDs = $alternativeIDs;
    }

    /**
     * @return string
     */
    public function getID()
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getMimeType()
    {
        return $this->mimeType;
    }

    /**
     * @return string
     */
    public function getCanonicalFileExtension()
    {
        return $this->canonicalFileExtension;
    }

    /**
     * @return string[]
     */
    public function getAlternativeIDs()
    {
        return $this->alternativeIDs;
    }

    /**
     * Get a format given its ID.
     *
     * @param \Imagine\Image\Format|string $format the format (a Format instance of a format ID)
     *
     * @return \Imagine\Image\Format|null
     */
    public static function get($format)
    {
        return static::getList()->find($format);
    }

    /**
     * @return \Imagine\Image\Format[]
     */
    public static function getAll()
    {
        return static::getList()->getAll();
    }

    /**
     * @return \Imagine\Image\FormatList
     */
    protected static function getList()
    {
        if (self::$all !== null) {
            return self::$all;
        }
        $class = new ReflectionClass(get_called_class());
        $formats = [];
        foreach ($class->getConstants() as $constantName => $constantValue) {
            if (strpos($constantName, 'ID_') === 0 && is_string($constantValue)) {
                $formats[] = static::create($constantValue);
            }
        }
        self::$all = new FormatList($formats);

        return self::$all;
    }

    /**
     * @param string $formatID
     *
     * @return static
     */
    protected static function create($formatID)
    {
        switch ($formatID) {
            case static::ID_JPEG:
                return new static($formatID, 'image/jpeg', 'jpg', ['jpg', 'pjpeg', 'jfif']);
            case static::ID_PDF:
                return new static($formatID, 'application/pdf', $formatID);
            case static::ID_TIFF:
                return new static($formatID, 'image/tiff', $formatID, ['tif']);
            case static::ID_WBMP:
                return new static($formatID, 'image/vnd.wap.wbmp', $formatID);
            default:
                return new static($formatID, "image/{$formatID}", $formatID);
        }
    }
}
