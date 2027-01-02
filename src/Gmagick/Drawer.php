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

use Imagine\Draw\DrawerInterface;
use Imagine\Driver\InfoProvider;
use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\RuntimeException;
use Imagine\Image\AbstractFont;
use Imagine\Image\Box;
use Imagine\Image\BoxInterface;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Point;
use Imagine\Image\PointInterface;

/**
 * Drawer implementation using the Gmagick PHP extension.
 */
final class Drawer implements DrawerInterface, InfoProvider
{
    /**
     * @var \Gmagick
     */
    private $gmagick;

    public function __construct(\Gmagick $gmagick)
    {
        $this->gmagick = $gmagick;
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
     * @see \Imagine\Draw\DrawerInterface::arc()
     */
    public function arc(PointInterface $center, BoxInterface $size, $start, $end, ColorInterface $color, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0) {
            return $this;
        }
        $x = $center->getX();
        $y = $center->getY();
        $width = $size->getWidth();
        $height = $size->getHeight();

        try {
            $arc = new \GmagickDraw();

            $arc->setstrokecolor($this->createPixel($color));
            $arc->setstrokewidth($thickness);
            $arc->setfillcolor('transparent');
            $arc->arc(
                $x - $width / 2,
                $y - $height / 2,
                $x + $width / 2,
                $y + $height / 2,
                $start,
                $end
            );

            $this->drawImage($arc, $color);

            $arc = null;
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw arc operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::chord()
     */
    public function chord(PointInterface $center, BoxInterface $size, $start, $end, ColorInterface $color, $fill = false, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0 && !$fill) {
            return $this;
        }
        $x = $center->getX();
        $y = $center->getY();
        $width = $size->getWidth();
        $height = $size->getHeight();

        try {
            $chord = new \GmagickDraw();

            $chord->setstrokecolor($this->createPixel($color));
            $chord->setstrokewidth($thickness);

            if ($fill) {
                $chord->setfillcolor($this->createPixel($color));
            } else {
                $x1 = (int) round($x + $width / 2 * cos(deg2rad($start)));
                $y1 = (int) round($y + $height / 2 * sin(deg2rad($start)));
                $x2 = (int) round($x + $width / 2 * cos(deg2rad($end)));
                $y2 = (int) round($y + $height / 2 * sin(deg2rad($end)));

                $this->line(new Point($x1, $y1), new Point($x2, $y2), $color, $thickness);

                $chord->setfillcolor('transparent');
            }

            $chord->arc($x - $width / 2, $y - $height / 2, $x + $width / 2, $y + $height / 2, $start, $end);

            $this->drawImage($chord, $color);

            $chord = null;
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw chord operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::circle()
     */
    public function circle(PointInterface $center, $radius, ColorInterface $color, $fill = false, $thickness = 1)
    {
        $diameter = $radius * 2;

        return $this->ellipse($center, new Box($diameter, $diameter), $color, $fill, $thickness);
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::ellipse()
     */
    public function ellipse(PointInterface $center, BoxInterface $size, ColorInterface $color, $fill = false, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0 && !$fill) {
            return $this;
        }
        $width = $size->getWidth();
        $height = $size->getHeight();

        try {
            $ellipse = new \GmagickDraw();

            $ellipse->setstrokecolor($this->createPixel($color));
            $ellipse->setstrokewidth($thickness);

            if ($fill) {
                $ellipse->setfillcolor($this->createPixel($color));
            } else {
                $ellipse->setfillcolor('transparent');
            }

            $ellipse->ellipse(
                $center->getX(),
                $center->getY(),
                $width / 2,
                $height / 2,
                0,
                360
            );

            $this->drawImage($ellipse, $color);

            $ellipse = null;
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw ellipse operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::line()
     */
    public function line(PointInterface $start, PointInterface $end, ColorInterface $color, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0) {
            return $this;
        }
        try {
            $line = new \GmagickDraw();

            $line->setstrokecolor($this->createPixel($color));
            $line->setstrokewidth($thickness);
            $line->setfillcolor($this->createPixel($color));
            $line->line(
                $start->getX(),
                $start->getY(),
                $end->getX(),
                $end->getY()
            );

            $this->drawImage($line, $color);

            $line = null;
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw line operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::pieSlice()
     */
    public function pieSlice(PointInterface $center, BoxInterface $size, $start, $end, ColorInterface $color, $fill = false, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0 && !$fill) {
            return $this;
        }
        $width = $size->getWidth();
        $height = $size->getHeight();

        $x1 = (int) round($center->getX() + $width / 2 * cos(deg2rad($start)));
        $y1 = (int) round($center->getY() + $height / 2 * sin(deg2rad($start)));
        $x2 = (int) round($center->getX() + $width / 2 * cos(deg2rad($end)));
        $y2 = (int) round($center->getY() + $height / 2 * sin(deg2rad($end)));

        if ($fill) {
            $this->chord($center, $size, $start, $end, $color, true, $thickness);
            $this->polygon(
                [
                    $center,
                    new Point($x1, $y1),
                    new Point($x2, $y2),
                ],
                $color,
                true,
                $thickness
            );
        } else {
            $this->arc($center, $size, $start, $end, $color, $thickness);
            $this->line($center, new Point($x1, $y1), $color, $thickness);
            $this->line($center, new Point($x2, $y2), $color, $thickness);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::dot()
     */
    public function dot(PointInterface $position, ColorInterface $color)
    {
        $x = $position->getX();
        $y = $position->getY();

        try {
            if ($this->gmagick->getimagecolorspace() === \Gmagick::COLORSPACE_CMYK) {
                // GraphicsMagick has no syntax for CMYK colors, and it converts to RGB the CMYK images it draws on
                $point = Image::createFromCMYKPixels(1, 1, Image::packCMYKColor($color));
                $this->gmagick->compositeimage($point, \Gmagick::COMPOSITE_COPY, $x, $y);
                $point->destroy();
            } elseif ($color->isOpaque()) {
                $point = new \GmagickDraw();
                $point->setfillcolor($this->createPixel($color));
                $point->point($x, $y);
                $this->gmagick->drawimage($point);
            } else {
                // GraphicsMagick replaces the pixel instead of blending it
                $point = new \Gmagick();
                $point->newimage(1, 1, Image::getColorString($this->adaptColor($color)));
                $this->gmagick->compositeimage($point, \Gmagick::COMPOSITE_DEFAULT, $x, $y);
                $point->destroy();
            }
            $point = null;
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw point operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::rectangle()
     */
    public function rectangle(PointInterface $leftTop, PointInterface $rightBottom, ColorInterface $color, $fill = false, $thickness = 1)
    {
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0 && !$fill) {
            return $this;
        }
        $minX = min($leftTop->getX(), $rightBottom->getX());
        $maxX = max($leftTop->getX(), $rightBottom->getX());
        $minY = min($leftTop->getY(), $rightBottom->getY());
        $maxY = max($leftTop->getY(), $rightBottom->getY());

        try {
            $rectangle = new \GmagickDraw();

            $rectangle->setstrokecolor($this->createPixel($color));
            $rectangle->setstrokewidth($thickness);

            if ($fill) {
                $rectangle->setfillcolor($this->createPixel($color));
            } else {
                $rectangle->setfillcolor('transparent');
            }
            $rectangle->rectangle($minX, $minY, $maxX, $maxY);
            $this->drawImage($rectangle, $color);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw polygon operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::polygon()
     */
    public function polygon(array $coordinates, ColorInterface $color, $fill = false, $thickness = 1)
    {
        if (count($coordinates) < 3) {
            throw new InvalidArgumentException(sprintf('Polygon must consist of at least 3 coordinates, %d given', count($coordinates)));
        }
        $thickness = max(0, (int) round($thickness));
        if ($thickness === 0 && !$fill) {
            return $this;
        }

        $points = array_map(static function (PointInterface $p) {
            return ['x' => $p->getX(), 'y' => $p->getY()];
        }, $coordinates);

        try {
            $polygon = new \GmagickDraw();

            $polygon->setstrokecolor($this->createPixel($color));
            $polygon->setstrokewidth($thickness);

            if ($fill) {
                $polygon->setfillcolor($this->createPixel($color));
            } else {
                $polygon->setfillcolor('transparent');
            }

            $polygon->polygon($points);

            $this->drawImage($polygon, $color);

            unset($polygon);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw polygon operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Imagine\Draw\DrawerInterface::text()
     */
    public function text($string, AbstractFont $font, PointInterface $position, $angle = 0, $width = null)
    {
        try {
            $text = new \GmagickDraw();

            $text->setfont($font->getFile());
            /*
             * @see http://www.php.net/manual/en/imagick.queryfontmetrics.php#101027
             *
             * ensure font resolution is the same as GD's hard-coded 96
             */
            $text->setfontsize((int) ($font->getSize() * (96 / 72)));
            $text->setfillcolor($this->createPixel($font->getColor()));

            if ($width !== null) {
                $string = $font->wrapText($string, $width, $angle);
            }

            $info = $this->gmagick->queryfontmetrics($text, $string);
            $rad = deg2rad($angle);
            $cos = cos($rad);
            $sin = sin($rad);

            $x1 = round(0 * $cos - 0 * $sin);
            $x2 = round($info['textWidth'] * $cos - $info['textHeight'] * $sin);
            $y1 = round(0 * $sin + 0 * $cos);
            $y2 = round($info['textWidth'] * $sin + $info['textHeight'] * $cos);

            $xdiff = 0 - min($x1, $x2);
            $ydiff = 0 - min($y1, $y2);

            $this->drawImage($text, $font->getColor(), [$position->getX() + $x1 + $xdiff, $position->getY() + $y2 + $ydiff, $angle, $string]);

            unset($text);
        } catch (\GmagickException $e) {
            throw new RuntimeException('Draw text operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * @param \Imagine\Image\Palette\Color\ColorInterface $color the color used by $draw, which must be set without the alpha
     * @param array{float|int, float|int, float|int, string}|null $annotation the arguments of annotateimage() (except the first one), if $draw is used to draw text
     *
     * @throws \GmagickException
     *
     * @return void
     */
    private function drawImage(\GmagickDraw $draw, ColorInterface $color, ?array $annotation = null)
    {
        if ($this->gmagick->getimagecolorspace() === \Gmagick::COLORSPACE_CMYK) {
            $this->drawCMYKImage($draw, $color, $annotation);

            return;
        }
        $alpha = $color->isOpaque() ? null : $color->getAlpha();
        if ($alpha === null) {
            $layer = $this->gmagick;
        } else {
            // Depending on its version, GraphicsMagick ignores the opacity of the colors, applies it twice, or makes the transparent pixels opaque:
            // we draw with the opaque color, and we fade the result
            $layer = new \Gmagick();
            $layer->newimage($this->gmagick->getimagewidth(), $this->gmagick->getimageheight(), (string) $this->adaptColor($color) . 'ff');
        }
        if ($annotation === null) {
            $layer->drawimage($draw);
        } else {
            $layer->annotateimage($draw, $annotation[0], $annotation[1], $annotation[2], $annotation[3]);
        }
        if ($alpha !== null) {
            $faded = Image::createFaded($layer, $alpha);
            $layer->destroy();
            $this->gmagick->compositeimage($faded, \Gmagick::COMPOSITE_DEFAULT, 0, 0);
            $faded->destroy();
        }
    }

    /**
     * Draws on a CMYK image.
     *
     * GraphicsMagick has no syntax for CMYK colors, and it converts to RGB the CMYK images it draws on: let's draw a mask, and use it to blend the color in the channels, one by one.
     *
     * @param \Imagine\Image\Palette\Color\ColorInterface $color the color to be used instead of the white set in $draw
     * @param array{float|int, float|int, float|int, string}|null $annotation
     *
     * @throws \Imagine\Exception\NotSupportedException
     * @throws \GmagickException
     *
     * @return void
     */
    private function drawCMYKImage(\GmagickDraw $draw, ColorInterface $color, ?array $annotation)
    {
        $values = Image::getCMYKValues($color);
        $width = $this->gmagick->getimagewidth();
        $height = $this->gmagick->getimageheight();
        $channels = [
            [\Gmagick::CHANNEL_CYAN, \Gmagick::COMPOSITE_COPYCYAN],
            [\Gmagick::CHANNEL_MAGENTA, \Gmagick::COMPOSITE_COPYMAGENTA],
            [\Gmagick::CHANNEL_YELLOW, \Gmagick::COMPOSITE_COPYYELLOW],
            [\Gmagick::CHANNEL_BLACK, \Gmagick::COMPOSITE_COPYBLACK],
        ];
        $layers = [];
        try {
            $mask = $layers[] = new \Gmagick();
            $mask->newimage($width, $height, '#000000');
            if ($annotation === null) {
                $mask->drawimage($draw);
            } else {
                $mask->annotateimage($draw, $annotation[0], $annotation[1], $annotation[2], $annotation[3]);
            }
            foreach ($channels as $index => [$channel, $composite]) {
                $plane = $layers[] = $this->gmagick->getimage();
                $plane->separateimagechannel($channel);
                $overlay = $layers[] = new \Gmagick();
                $overlay->newimage($width, $height, '#' . str_repeat(sprintf('%02x', $values[$index]), 3));
                $overlay->compositeimage($mask, \Gmagick::COMPOSITE_COPYOPACITY, 0, 0);
                $plane->compositeimage($overlay, \Gmagick::COMPOSITE_OVER, 0, 0);
                $this->gmagick->compositeimage($plane, $composite, 0, 0);
            }
        } finally {
            foreach ($layers as $layer) {
                $layer->destroy();
            }
        }
    }

    /**
     * @throws \GmagickPixelException
     *
     * @return \GmagickPixel
     */
    private function createPixel(ColorInterface $color)
    {
        // The CMYK images are drawn through a white mask
        return new \GmagickPixel($this->gmagick->getimagecolorspace() === \Gmagick::COLORSPACE_CMYK ? '#ffffff' : Image::getRGBString($this->adaptColor($color)));
    }

    /**
     * @return \Imagine\Image\Palette\Color\ColorInterface
     */
    private function adaptColor(ColorInterface $color)
    {
        return $this->gmagick->getimagecolorspace() === \Gmagick::COLORSPACE_GRAY ? Image::getGrayColor($color) : $color;
    }
}
