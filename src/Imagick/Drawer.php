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

use Imagine\Draw\DrawerInterface;
use Imagine\Driver\InfoProvider;
use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\RuntimeException;
use Imagine\Image\AbstractFont;
use Imagine\Image\Box;
use Imagine\Image\BoxInterface;
use Imagine\Image\Palette\Color\CMYK as CMYKColor;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Point;
use Imagine\Image\PointInterface;
use Imagine\Utils\ErrorHandling;

/**
 * Drawer implementation using the Imagick PHP extension.
 */
final class Drawer implements DrawerInterface, InfoProvider
{
    /**
     * @var \Imagick
     */
    private $imagick;

    public function __construct(\Imagick $imagick)
    {
        $this->imagick = $imagick;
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
            $arc = new \ImagickDraw();

            $this->setStrokeColor($arc, $color);
            $arc->setStrokeWidth($thickness);
            $arc->setFillColor('transparent');
            $arc->arc($x - $width / 2, $y - $height / 2, $x + $width / 2, $y + $height / 2, $start, $end);

            $this->draw($arc, $color);

            $arc->clear();
            $arc->destroy();
        } catch (\ImagickException $e) {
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
            $chord = new \ImagickDraw();

            $this->setStrokeColor($chord, $color);
            $chord->setStrokeWidth($thickness);

            if ($fill) {
                $this->setFillColor($chord, $color);
            } else {
                $from = new Point((int) round($x + $width / 2 * cos(deg2rad($start))), (int) round($y + $height / 2 * sin(deg2rad($start))));
                $to = new Point((int) round($x + $width / 2 * cos(deg2rad($end))), (int) round($y + $height / 2 * sin(deg2rad($end))));
                $this->line($from, $to, $color, $thickness);
                $chord->setFillColor('transparent');
            }

            $chord->arc(
                $x - $width / 2,
                $y - $height / 2,
                $x + $width / 2,
                $y + $height / 2,
                $start,
                $end
            );

            $this->draw($chord, $color);

            $chord->clear();
            $chord->destroy();
        } catch (\ImagickException $e) {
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
            $ellipse = new \ImagickDraw();

            $this->setStrokeColor($ellipse, $color);
            $ellipse->setStrokeWidth($thickness);

            if ($fill) {
                $this->setFillColor($ellipse, $color);
            } else {
                $ellipse->setFillColor('transparent');
            }

            $ellipse->ellipse(
                $center->getX(),
                $center->getY(),
                $width / 2,
                $height / 2,
                0,
                360
            );

            if ($this->draw($ellipse, $color) === false) {
                throw new RuntimeException('Ellipse operation failed');
            }

            $ellipse->clear();
            $ellipse->destroy();
        } catch (\ImagickException $e) {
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
            $line = new \ImagickDraw();

            $this->setStrokeColor($line, $color);
            $line->setStrokeWidth($thickness);
            $this->setFillColor($line, $color);
            $line->line(
                $start->getX(),
                $start->getY(),
                $end->getX(),
                $end->getY()
            );

            $this->draw($line, $color);

            $line->clear();
            $line->destroy();
        } catch (\ImagickException $e) {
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
            if ($color->isOpaque() && !$this->mustDrawWithMask($color)) {
                $point = new \ImagickDraw();
                $this->setFillColor($point, $color);
                $point->point($x, $y);
                $this->imagick->drawimage($point);
            } else {
                // Some ImageMagick versions replace the pixel instead of blending it
                $alpha = ($color->getAlpha() ?? 100) / 100;
                $point = new \Imagick();
                $pixel = $this->getColor($color);
                $point->newImage(1, 1, $pixel);
                $pixel->clear();
                $pixel->destroy();
                // setImageOpacity was replaced with setImageAlpha in php-imagick v3.4.3
                if (method_exists($point, 'setImageAlpha')) {
                    $point->setImageAlpha($alpha);
                } else {
                    ErrorHandling::ignoring(E_DEPRECATED, static function () use ($point, $alpha) {
                        $point->setImageOpacity($alpha);
                    });
                }
                $this->imagick->compositeImage($point, \Imagick::COMPOSITE_OVER, $x, $y);
            }

            $point->clear();
            $point->destroy();
        } catch (\ImagickException $e) {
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
            $rectangle = new \ImagickDraw();
            $this->setStrokeColor($rectangle, $color);
            $rectangle->setStrokeWidth($thickness);

            if ($fill) {
                $this->setFillColor($rectangle, $color);
            } else {
                $rectangle->setFillColor('transparent');
            }

            $rectangle->rectangle($minX, $minY, $maxX, $maxY);
            $this->draw($rectangle, $color);

            $rectangle->clear();
            $rectangle->destroy();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Draw rectangle operation failed', $e->getCode(), $e);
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
            $polygon = new \ImagickDraw();

            $this->setStrokeColor($polygon, $color);
            $polygon->setStrokeWidth($thickness);

            if ($fill) {
                $this->setFillColor($polygon, $color);
            } else {
                $polygon->setFillColor('transparent');
            }

            $polygon->polygon($points);
            $this->draw($polygon, $color);

            $polygon->clear();
            $polygon->destroy();
        } catch (\ImagickException $e) {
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
            $text = new \ImagickDraw();

            $text->setFont($font->getFile());
            // Ensure font resolution is the same as GD's hard-coded 96
            if (static::getDriverInfo()->hasFeature(DriverInfo::FEATURE_CUSTOMRESOLUTION)) {
                $text->setResolution(96, 96);
                $text->setFontSize($font->getSize());
            } else {
                $text->setFontSize((int) ($font->getSize() * (96 / 72)));
            }
            $color = $font->getColor();
            $this->setFillColor($text, $color);
            $text->setTextAntialias(true);

            if ($width !== null) {
                $string = $font->wrapText($string, $width, $angle);
            }

            $info = $this->imagick->queryFontMetrics($text, $string);
            $rad = deg2rad($angle);
            $cos = cos($rad);
            $sin = sin($rad);

            // round(0 * $cos - 0 * $sin)
            $x1 = 0;
            $x2 = round($info['characterWidth'] * $cos - $info['characterHeight'] * $sin);
            // round(0 * $sin + 0 * $cos)
            $y1 = 0;
            $y2 = round($info['characterWidth'] * $sin + $info['characterHeight'] * $cos);

            $xdiff = 0 - min($x1, $x2);
            $ydiff = 0 - min($y1, $y2);

            $mask = $this->mustDrawWithMask($color) ? $this->createMask() : null;
            ($mask ?? $this->imagick)->annotateImage(
                $text,
                $position->getX() + $x1 + $xdiff,
                $position->getY() + $y2 + $ydiff,
                $angle,
                $string
            );
            if ($mask !== null) {
                $this->pasteColorThroughMask($mask, $color);
            }

            $text->clear();
            $text->destroy();
        } catch (\ImagickException $e) {
            throw new RuntimeException('Draw text operation failed', $e->getCode(), $e);
        }

        return $this;
    }

    /**
     * Creates an ImagickPixel instance from a ColorInterface instance.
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
     * @return void
     */
    private function setFillColor(\ImagickDraw $draw, ColorInterface $color)
    {
        if ($this->mustDrawWithMask($color)) {
            $draw->setFillColor(new \ImagickPixel('#fff'));

            return;
        }
        // Some ImageMagick versions ignore the alpha of the fill color
        $draw->setFillColor(new \ImagickPixel($this->getColorString($color)));
        if (!$color->isOpaque()) {
            $draw->setFillOpacity($color->getAlpha() / 100);
        }
    }

    /**
     * @return void
     */
    private function setStrokeColor(\ImagickDraw $draw, ColorInterface $color)
    {
        if ($this->mustDrawWithMask($color)) {
            $draw->setStrokeColor(new \ImagickPixel('#fff'));

            return;
        }
        // Some ImageMagick versions ignore the alpha of the stroke color
        $draw->setStrokeColor(new \ImagickPixel($this->getColorString($color)));
        if (!$color->isOpaque()) {
            $draw->setStrokeOpacity($color->getAlpha() / 100);
        }
    }

    /**
     * @return string
     */
    private function getColorString(ColorInterface $color)
    {
        // The Image class sets this colorspace from the palette (the one of the frames may still be RGB)
        if ($this->imagick->getColorspace() === \Imagick::COLORSPACE_GRAY) {
            return (string) Image::getGrayColor($color);
        }

        return $this->imagick->getImageColorspace() === \Imagick::COLORSPACE_CMYK ? (string) $color : Image::getRGBString($color);
    }

    /**
     * ImagickDraw carries only three color channels, so it can't draw CMYK colors on CMYK images:
     * the shape is drawn in a mask, which is then used to paste a layer filled with the color.
     *
     * @return bool
     */
    private function mustDrawWithMask(ColorInterface $color)
    {
        return $color instanceof CMYKColor && $this->imagick->getImageColorspace() === \Imagick::COLORSPACE_CMYK;
    }

    /**
     * @return bool
     */
    private function draw(\ImagickDraw $draw, ColorInterface $color)
    {
        if (!$this->mustDrawWithMask($color)) {
            return $this->imagick->drawImage($draw);
        }
        $mask = $this->createMask();
        $result = $mask->drawImage($draw);
        $this->pasteColorThroughMask($mask, $color);

        return $result;
    }

    /**
     * @return \Imagick
     */
    private function createMask()
    {
        $mask = new \Imagick();
        $mask->newImage($this->imagick->getImageWidth(), $this->imagick->getImageHeight(), new \ImagickPixel('transparent'));

        return $mask;
    }

    /**
     * Trimming removes what is like the corners of the image: it's safe only if nothing has been drawn there.
     *
     * @return bool
     */
    private function canTrimMask(\Imagick $mask)
    {
        $maxX = $mask->getImageWidth() - 1;
        $maxY = $mask->getImageHeight() - 1;
        foreach ([[0, 0], [$maxX, 0], [0, $maxY], [$maxX, $maxY]] as [$x, $y]) {
            if ($mask->getImagePixelColor($x, $y)->getColorValue(\Imagick::COLOR_ALPHA) > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return void
     */
    private function pasteColorThroughMask(\Imagick $mask, ColorInterface $color)
    {
        $x = 0;
        $y = 0;
        if ($this->canTrimMask($mask)) {
            // Work only on the area where something has been drawn
            $mask->trimImage(0);
            $page = $mask->getImagePage();
            $x = $page['x'];
            $y = $page['y'];
            $mask->setImagePage(0, 0, 0, 0);
        }
        $layer = new \Imagick();
        $layer->newImage($mask->getImageWidth(), $mask->getImageHeight(), new \ImagickPixel((string) $color));
        $layer->setImageMatte(true);
        $layer->compositeImage($mask, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);
        $this->imagick->compositeImage($layer, \Imagick::COMPOSITE_OVER, $x, $y);
        $layer->clear();
        $layer->destroy();
        $mask->clear();
        $mask->destroy();
    }
}
