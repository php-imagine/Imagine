Handling exceptions
===================

Imagine is good with exceptions, in fact, it will throw a lot of them for every possible thing that goes wrong. There are no methods that return ``false`` on failure, its all exception based.

Exception interface
-------------------

Every exception class in Imagine implements Exception_ (``Imagine\Exception\Exception``) interface, making it possible to catch all Imagine exceptions without catching anything not Imagine specific.

.. code-block:: php

    <?php

    try {
        $imagine = new Imagine\Gd\Imagine();

        $imagine->open('/path/to/image.jpg')
            ->thumbnail(new Imagine\Image\Box(50, 50))
            ->save('/path/to/image/thumbnail.png');
    } catch (Imagine\Exception\Exception $e) {
        // handle the exception
    }

This is too generic however and might not work for everyone.

Exception classes
-----------------

In Imagine, each exception class is extending one of the SPL exception classes, so even if you simply handle SPL exception, Imagine should fit right in. For example ``Imagine\Exception\InvalidArgumentException`` class extends ``InvalidArgumentException``, letting you catch it as an SPL exception or by catching its instance specifically

.. NOTE::
    This technique came from Zend Framework 2

Memory limit and the GD driver
------------------------------

When PHP uses its bundled GD library (that is, when the ``GD_BUNDLED`` PHP constant is ``1``, as on Windows), the images are stored in the PHP memory, so they are subject to the ``memory_limit`` PHP setting.
If the memory is exhausted, PHP stops with a fatal error that can't be caught.

Every image needs at least 4 bytes per pixel (for example, about 16 MB for an image of 2000x2000 pixels), and many operations need more while they run: for example, loading a PNG file may need almost twice that amount.
Before creating, opening, copying, cropping, resizing or flipping an image, the GD driver checks that the available memory is at least that minimum, and throws an ``Imagine\Exception\RuntimeException`` otherwise.

Since the check can't account for the extra memory used while an operation runs, it doesn't rule out the fatal error.
If your application accepts images of any size, you can check their size before opening them (for example with the ``getimagesize()`` PHP function), or use the Imagick or Gmagick drivers: the memory used by their images isn't subject to the ``memory_limit`` PHP setting.

.. _Exception: ../_static/API/Imagine/Exception.html