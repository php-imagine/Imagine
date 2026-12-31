<?php

namespace Imagine\Utils;

/**
 * The graphics libraries store different loop counts in GIF files, depending on the library and on its version:
 * this class makes the stored value predictable.
 */
class AnimatedGif
{
    /**
     * The start of the block that contains the loop count.
     *
     * @var string
     */
    public const LOOP_BLOCK_START = "\x21\xFF\x0BNETSCAPE2.0\x03\x01";

    /**
     * Set the number of times an animated GIF is played.
     *
     * @param string $data the contents of a file
     * @param int $loops the number of loops (nothing is done if it's less than 2: every library stores those values in the same way)
     *
     * @return string $data is returned as is if it's not a GIF that contains the loop count
     */
    public static function setLoops($data, $loops)
    {
        if ($loops < 2) {
            return $data;
        }
        $offset = self::getLoopCountOffset(static function ($offset, $length) use ($data) {
            return (string) substr($data, $offset, $length);
        });

        return $offset === null ? $data : substr_replace($data, self::encodeLoops($loops), $offset, 2);
    }

    /**
     * Set the number of times an animated GIF file is played.
     *
     * @param string $path
     * @param int $loops the number of loops (nothing is done if it's less than 2: every library stores those values in the same way)
     *
     * @return bool FALSE if the file can't be opened or updated, TRUE otherwise (even if the file is not a GIF that contains the loop count)
     */
    public static function setLoopsInFile($path, $loops)
    {
        if ($loops < 2) {
            return true;
        }
        $fd = @fopen($path, 'r+b');
        if ($fd === false) {
            return false;
        }
        $offset = self::getLoopCountOffset(static function ($offset, $length) use ($fd) {
            return fseek($fd, $offset) === 0 ? (string) fread($fd, $length) : '';
        });
        $result = $offset === null || (fseek($fd, $offset) === 0 && fwrite($fd, self::encodeLoops($loops)) === 2);
        fclose($fd);

        return $result;
    }

    /**
     * @param int $loops
     *
     * @return string
     */
    private static function encodeLoops($loops)
    {
        // The file contains the number of repetitions after the first time the animation is played
        return pack('v', min($loops - 1, 0xFFFF));
    }

    /**
     * @param callable(int, int<1, max>): string $read a function that receives an offset and a length, and returns the bytes found there
     *
     * @return int|null NULL if the data is not a GIF that contains the loop count
     */
    private static function getLoopCountOffset($read)
    {
        $header = $read(0, 13);
        if (strlen($header) !== 13 || strpos($header, 'GIF89a') !== 0) {
            return null;
        }
        $flags = ord($header[10]);
        $offset = 13 + (($flags & 0x80) === 0 ? 0 : 3 * (2 << ($flags & 0x07)));
        $blockStartLength = strlen(self::LOOP_BLOCK_START);
        // The loop count is in one of the extension blocks that precede the first frame
        while (true) {
            $block = $read($offset, $blockStartLength + 2);
            if ($block === '' || $block[0] !== "\x21") {
                return null;
            }
            if (strlen($block) === $blockStartLength + 2 && strpos($block, self::LOOP_BLOCK_START) === 0) {
                return $offset + $blockStartLength;
            }
            $offset += 2;
            do {
                $size = $read($offset, 1);
                if ($size === '') {
                    return null;
                }
                $offset += 1 + ord($size);
            } while ($size !== "\x00");
        }
    }
}
