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

    /**
     * @param \Imagick $imagick
     */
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

            $this->imagick->drawImage($arc);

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

            $this->imagick->drawImage($chord);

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

            if ($this->imagick->drawImage($ellipse) === false) {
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

            $this->imagick->drawImage($line);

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
                array(
                    $center,
                    new Point($x1, $y1),
                    new Point($x2, $y2),
                ),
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
            if ($color->isOpaque()) {
                $point = new \ImagickDraw();
                $this->setFillColor($point, $color);
                $point->point($x, $y);
                $this->imagick->drawimage($point);
            } else {
                // Some ImageMagick versions replace the pixel instead of blending it
                $point = new \Imagick();
                $pixel = $this->getColor($color);
                $point->newImage(1, 1, $pixel);
                $pixel->clear();
                $pixel->destroy();
                // setImageOpacity was replaced with setImageAlpha in php-imagick v3.4.3
                if (method_exists($point, 'setImageAlpha')) {
                    $point->setImageAlpha($color->getAlpha() / 100);
                } else {
                    ErrorHandling::ignoring(E_DEPRECATED, function () use ($point, $color) {
                        $point->setImageOpacity($color->getAlpha() / 100);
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
            $this->imagick->drawImage($rectangle);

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
        $points = array_map(function (PointInterface $p) {
            return array('x' => $p->getX(), 'y' => $p->getY());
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
            $this->imagick->drawImage($polygon);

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
            $this->setFillColor($text, $font->getColor());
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

            $this->imagick->annotateImage(
                $text,
                $position->getX() + $x1 + $xdiff,
                $position->getY() + $y2 + $ydiff,
                $angle,
                $string
            );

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
     * @param \Imagine\Image\Palette\Color\ColorInterface $color
     *
     * @return \ImagickPixel
     */
    private function getColor(ColorInterface $color)
    {
        $pixel = new \ImagickPixel((string) $color);
        $pixel->setColorValue(\Imagick::COLOR_ALPHA, $color->getAlpha() / 100);

        return $pixel;
    }

    /**
     * @param \ImagickDraw $draw
     * @param \Imagine\Image\Palette\Color\ColorInterface $color
     *
     * @return void
     */
    private function setFillColor(\ImagickDraw $draw, ColorInterface $color)
    {
        // Some ImageMagick versions ignore the alpha of the fill color
        $draw->setFillColor(new \ImagickPixel((string) $color));
        if (!$color->isOpaque()) {
            $draw->setFillOpacity($color->getAlpha() / 100);
        }
    }

    /**
     * @param \ImagickDraw $draw
     * @param \Imagine\Image\Palette\Color\ColorInterface $color
     *
     * @return void
     */
    private function setStrokeColor(\ImagickDraw $draw, ColorInterface $color)
    {
        // Some ImageMagick versions ignore the alpha of the stroke color
        $draw->setStrokeColor(new \ImagickPixel((string) $color));
        if (!$color->isOpaque()) {
            $draw->setStrokeOpacity($color->getAlpha() / 100);
        }
    }
}
