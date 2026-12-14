<?php

namespace Imagine\Test\Utils;

use Imagine\Test\ImagineTestCase;
use Imagine\Utils\AnimatedGif;

class AnimatedGifTest extends ImagineTestCase
{
    /**
     * @dataProvider provideLoops
     *
     * @param string $data
     * @param int $loops
     * @param string $expected
     */
    public function testSetLoops($data, $loops, $expected)
    {
        $this->assertSame(bin2hex($expected), bin2hex(AnimatedGif::setLoops($data, $loops)));
    }

    /**
     * @dataProvider provideLoops
     *
     * @param string $data
     * @param int $loops
     * @param string $expected
     */
    public function testSetLoopsInFile($data, $loops, $expected)
    {
        $filename = $this->getTemporaryFilename('.gif');
        file_put_contents($filename, $data);
        $this->assertTrue(AnimatedGif::setLoopsInFile($filename, $loops));
        $this->assertSame(bin2hex($expected), bin2hex(file_get_contents($filename)));
    }

    public function provideLoops()
    {
        $comment = "\x21\xFE" . self::subBlocks('NETSCAPE2.0 ' . AnimatedGif::LOOP_BLOCK_START . "\x09\x00\x00" . str_repeat('x', 300));
        $extension = "\x21\xFF\x0BIMAGINE1.00" . self::subBlocks("\x01\x09\x00");
        $truncated = substr(self::gif('', self::loopBlock(9)), 0, 13 + 6 + strlen(AnimatedGif::LOOP_BLOCK_START) + 1);

        return array(
            'three loops' => array(self::gif('', self::loopBlock(9)), 3, self::gif('', self::loopBlock(2))),
            'two loops' => array(self::gif('', self::loopBlock(0)), 2, self::gif('', self::loopBlock(1))),
            'more loops than a GIF can store' => array(self::gif('', self::loopBlock(9)), 70000, self::gif('', self::loopBlock(0xFFFF))),
            'no global color table' => array(self::gif('', self::loopBlock(9), false), 300, self::gif('', self::loopBlock(299), false)),
            'other blocks before the loop count' => array(self::gif($comment . $extension, self::loopBlock(9)), 3, self::gif($comment . $extension, self::loopBlock(2))),
            'infinite loops' => array(self::gif('', self::loopBlock(9)), 0, self::gif('', self::loopBlock(9))),
            'one loop' => array(self::gif('', self::loopBlock(9)), 1, self::gif('', self::loopBlock(9))),
            'no loop count' => array(self::gif($comment, ''), 3, self::gif($comment, '')),
            'loop count after the first frame' => array(self::gif('', '') . self::loopBlock(9), 3, self::gif('', '') . self::loopBlock(9)),
            'truncated' => array($truncated, 3, $truncated),
            'old GIF version' => array('GIF87a' . substr(self::gif('', self::loopBlock(9)), 6), 3, 'GIF87a' . substr(self::gif('', self::loopBlock(9)), 6)),
            'not a GIF' => array(file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/google.png'), 3, file_get_contents(IMAGINE_TEST_FIXTURESFOLDER . '/google.png')),
            'empty' => array('', 3, ''),
        );
    }

    public function testSetLoopsInMissingFile()
    {
        $this->assertFalse(AnimatedGif::setLoopsInFile($this->getTemporaryFilename('.gif') . '/missing.gif', 3));
    }

    /**
     * Build a GIF with a single 1x1 frame.
     *
     * @param string $blocksBeforeLoopCount
     * @param string $loopBlock
     * @param bool $globalColorTable
     *
     * @return string
     */
    private static function gif($blocksBeforeLoopCount, $loopBlock, $globalColorTable = true)
    {
        $colorTable = "\x00\x00\x00\xFF\xFF\xFF";

        return 'GIF89a'
            . "\x01\x00\x01\x00" . ($globalColorTable ? "\x80" : "\x00") . "\x00\x00"
            . ($globalColorTable ? $colorTable : '')
            . $blocksBeforeLoopCount
            . $loopBlock
            . "\x2C\x00\x00\x00\x00\x01\x00\x01\x00" . ($globalColorTable ? "\x00" : "\x80" . $colorTable)
            . "\x02\x02\x44\x01\x00"
            . "\x3B"
        ;
    }

    /**
     * @param int $repetitions
     *
     * @return string
     */
    private static function loopBlock($repetitions)
    {
        return AnimatedGif::LOOP_BLOCK_START . pack('v', $repetitions) . "\x00";
    }

    /**
     * @param string $data
     *
     * @return string
     */
    private static function subBlocks($data)
    {
        $result = '';
        foreach (str_split($data, 255) as $chunk) {
            $result .= chr(strlen($chunk)) . $chunk;
        }

        return $result . "\x00";
    }
}
