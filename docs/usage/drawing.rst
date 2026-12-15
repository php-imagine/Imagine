Drawing shapes on an image
==========================

Imagine also provides a fully-featured drawing API, inspired by Python's PIL.
To use the api, you need to get a drawer instance from you current image instance, using ``ImageInterface::draw()`` method.

Example
-------

.. code-block:: php

    <?php
    $palette = new Imagine\Image\Palette\RGB();

    $image = $imagine->create(new Box(400, 300), $palette->color('#000'));

    $image->draw()
        ->ellipse(new Point(200, 150), new Box(300, 225), $image->palette()->color('fff'));

    $image->save('/path/to/ellipse.png');

The above example would draw an ellipse on a black 400x300px image, of white color. It would place the ellipse in the center of the image, and set its larger radius to 300px, with a smaller radius of 225px. You could also make the ellipse filled,  by passing `true` as the last parameter

Text
----

To draw some text you need a font, that you can create with ``ImagineInterface::font()``, passing the path of the font file (for example a TrueType ``.ttf`` file), its size in points and its color.
Then you can draw the text with ``DrawerInterface::text()``, passing the text, the font and the position of the top left corner of the text:

.. code-block:: php

    <?php
    use Imagine\Image\Box;
    use Imagine\Image\Point;

    $imagine = new Imagine\Gd\Imagine();
    $palette = new Imagine\Image\Palette\RGB();
    $image = $imagine->create(new Box(400, 300), $palette->color('fff'));
    $font = $imagine->font('/path/to/font.ttf', 20, $palette->color('000'));

    $image->draw()->text('Hello world!', $font, new Point(10, 10));

.. NOTE::
   ``DrawerInterface::text()`` requires an ``Imagine\Image\AbstractFont`` instance, like the fonts returned by ``ImagineInterface::font()``.
   In a future major version it will accept any ``Imagine\Image\FontInterface`` instance: if you implement ``DrawerInterface`` in your own classes, keep in mind that the type of the ``$font`` parameter of ``text()`` will change.

``DrawerInterface::text()`` also accepts two optional arguments:

* ``$angle`` - the rotation of the text, in degrees (clockwise)

* ``$width`` - the maximum width of the text, in pixels: longer text is wrapped on multiple lines

.. code-block:: php

    <?php
    // Draw the text rotated by 45 degrees
    $image->draw()->text('Hello world!', $font, new Point(10, 50), 45);
    // Draw the text on multiple lines, each one at most 150 pixels wide
    $image->draw()->text('This text is too long to fit in a single line', $font, new Point(200, 10), 0, 150);

The font returned by ``ImagineInterface::font()`` has the following methods:

* ``->getFile()`` - returns font file path

* ``->getSize()`` - returns integer size in points (e.g. 10pt = 10)

* ``->getColor()`` - returns ``Imagine\Image\Palette\Color\ColorInterface`` instance, representing current font color

* ``->box($string, $angle = 0)`` - returns ``Imagine\Image\BoxInterface`` instance, representing the estimated size of the ``$string`` at the given ``$angle`` on the image

* ``->wrapText($string, $maxWidth, $angle = 0)`` - returns the ``$string`` with the line breaks needed so that it's at most ``$maxWidth`` pixels wide

For example, you can use ``box()`` to draw some text at the center of the image:

.. code-block:: php

    <?php
    $text = 'Hello world!';
    $textSize = $font->box($text);
    $imageSize = $image->getSize();
    $position = new Point(
        ($imageSize->getWidth() - $textSize->getWidth()) / 2,
        ($imageSize->getHeight() - $textSize->getHeight()) / 2
    );
    $image->draw()->text($text, $font, $position);
