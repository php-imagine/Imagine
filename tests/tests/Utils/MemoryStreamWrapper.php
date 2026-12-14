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

/**
 * A PHP stream wrapper that keeps the files in memory.
 */
class MemoryStreamWrapper
{
    const SCHEME = 'imaginetest';

    /**
     * The contents of the files, indexed by their full path.
     *
     * @var string[]
     */
    public static $files = array();

    /**
     * @var resource|null
     */
    public $context;

    /**
     * @var string
     */
    private $path;

    /**
     * @var int
     */
    private $position;

    public static function register()
    {
        self::unregister();
        stream_wrapper_register(self::SCHEME, __CLASS__);
    }

    public static function unregister()
    {
        self::$files = array();
        if (in_array(self::SCHEME, stream_get_wrappers(), true)) {
            stream_wrapper_unregister(self::SCHEME);
        }
    }

    public function stream_open($path, $mode, $options, &$openedPath)
    {
        $this->path = $path;
        $this->position = 0;
        if (strpbrk($mode, 'wax') === false) {
            return isset(self::$files[$path]);
        }
        if ($mode[0] !== 'a' || !isset(self::$files[$path])) {
            self::$files[$path] = '';
        }

        return true;
    }

    public function stream_read($count)
    {
        $result = (string) substr(self::$files[$this->path], $this->position, $count);
        $this->position += strlen($result);

        return $result;
    }

    public function stream_write($data)
    {
        $contents = self::$files[$this->path];
        self::$files[$this->path] = substr($contents, 0, $this->position) . $data . substr($contents, $this->position + strlen($data));
        $this->position += strlen($data);

        return strlen($data);
    }

    public function stream_eof()
    {
        return $this->position >= strlen(self::$files[$this->path]);
    }

    public function stream_tell()
    {
        return $this->position;
    }

    public function stream_seek($offset, $whence)
    {
        switch ($whence) {
            case SEEK_SET:
                $position = $offset;
                break;
            case SEEK_CUR:
                $position = $this->position + $offset;
                break;
            default:
                $position = strlen(self::$files[$this->path]) + $offset;
                break;
        }
        if ($position < 0) {
            return false;
        }
        $this->position = $position;

        return true;
    }

    public function stream_flush()
    {
        return true;
    }

    public function stream_close()
    {
    }

    public function stream_stat()
    {
        return $this->url_stat($this->path, 0);
    }

    public function url_stat($path, $flags)
    {
        if (!isset(self::$files[$path])) {
            return false;
        }

        return array(
            'dev' => 0,
            'ino' => 0,
            'mode' => 0100666,
            'nlink' => 1,
            'uid' => 0,
            'gid' => 0,
            'rdev' => 0,
            'size' => strlen(self::$files[$path]),
            'atime' => 0,
            'mtime' => 0,
            'ctime' => 0,
            'blksize' => -1,
            'blocks' => -1,
        );
    }
}
