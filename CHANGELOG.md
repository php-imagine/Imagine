# CHANGELOG

### NEXT (YYYY-MM-DD)
- Fix losing the changes made to an image after reading its layers with the Imagick and Gmagick drivers: the layers are copies of the frames, and when saving they replaced the frames even if the image had been changed in the meantime (for example, a `resize()` after a `foreach` on `layers()` was not saved). The changes made to the layers are now applied as soon as the image is used, and the layers read before changing the image are no longer bound to it. Removing a layer after reading the layers no longer makes saving fail (#1024, @mlocati)
- Fix `strip()` and `profile()` on images with more than one frame with the Imagick and Gmagick drivers: they worked only on one frame, so the other ones kept their metadata and their color profile (#1023, @mlocati)
- Fix `usePalette()` on images with more than one frame with the Imagick and Gmagick drivers: only one frame was converted, and the frames returned by `layers()` could still use the previous palette (#1022, @mlocati)
- `flipHorizontally()` and `flipVertically()` now flip every frame of the images with more than one frame (for example the animated GIF files) with the Imagick and Gmagick drivers: only one frame was flipped. With the Imagick driver, `crop()` and `resize()` now keep the changes previously made to the single frames (#1021, @mlocati)
- The Gmagick driver now reduces the frames of the opaque animations to the area that changes, after `crop()`, `resize()` and `rotate()`: the saved files are smaller. The frames that are identical to the previous one are removed, and the previous one is shown for a longer time (#1020, @mlocati)
- `crop()` and `resize()` now work on every frame of the images with more than one frame (for example the animated GIF files) with the Gmagick driver too: only one frame was cropped or resized. The Gmagick driver also resets the page offset of the cropped images: files like GIF and PNG stored the position of the cropped area (#1019, @mlocati)
- Fix the duration of the animations after `crop()`, `resize()` and `rotate()` with the Imagick driver: recent ImageMagick versions drop the frames that are identical to the previous one, and their delay was lost (#1018, @mlocati)
- `rotate()` now rotates every frame of the images with more than one frame (for example the animated GIF files) with the Imagick and Gmagick drivers: only one frame was rotated. To rotate a single frame, call `rotate()` on it (`$image->layers()[$index]->rotate(...)`) (#1017, @mlocati)
- Fix `rotate()` of CMYK images with the Imagick driver when the background is not a CMYK color: the new areas had a wrong color (#1016, @mlocati)
- Fix `fill()` on CMYK images with the Imagick driver: the colors were wrong, except when using horizontal and vertical gradients with ImageMagick 7 (#1015, @mlocati)
- The colors used on images with a grayscale palette are now converted to gray by the Imagick and Gmagick drivers (`fill()`, `rotate()`, shapes and texts): those images ended up containing colors, and `getColorAt()` returned only their red channel. To use other colors, call `usePalette(new RGB())` first (#1013, @mlocati)
- The default ICC profile of the grayscale palette is now a gray with the tone curve of sRGB instead of a profile for offset printing: `usePalette()` no longer changes the grays of the images (`#808080` became `#5b5b5b`, and the 44 darkest levels became black). To get the previous results, call `useProfile()` with the `src/resources/colormanagement.org/ISOcoated_v2_grey1c_bas.ICC` profile (#1014, @mlocati)
- Fix saving PNG files with the Imagick driver when ImageMagick 7 is built without HDRI (for example on Windows): in grayscale images the fully transparent pixels could become opaque (#1012, @mlocati)
- Fix using CMYK colors on RGB and grayscale images with the Imagick driver (`fill()`, `rotate()`, shapes and texts): depending on the ImageMagick version, the resulting color was wrong (often black). The colors are now converted to RGB (#1010, @mlocati)
- Fix using CMYK colors on RGB and grayscale images with the Gmagick driver (`fill()`, `rotate()`, shapes and texts): it always failed with a `GmagickPixelException`. The colors are now converted to RGB (#1009, @mlocati)
- The Gmagick driver now throws a `NotSupportedException` when saving CMYK images as JPEG with GraphicsMagick 1.3.46, which would silently write RGB files (#1007, @mlocati)
- Fix drawing shapes and texts on CMYK images with the Gmagick driver: it always failed with a `GmagickPixelException`. The Gmagick driver now supports the `FEATURE_GETCMYKCOLORSCORRECTLY` feature (#1006, @mlocati)
- Fix `fill()` and `draw()->dot()` on CMYK images with the Gmagick driver: they always failed with a `GmagickPixelException` (#1005, @mlocati)
- Fix rotating CMYK images with the Gmagick driver: it always failed with a `GmagickPixelException` (#1004, @mlocati)
- Fix creating images with a CMYK color with the Gmagick driver: the color was different from the requested one, and the images contained a color profile (#1003, @mlocati)
- Fix `getColorAt()` and `histogram()` on CMYK images with the Gmagick driver: the black was always 0 (#1002, @mlocati)
- Fix opening CMYK images that have an alpha channel with the Gmagick driver: the transparency was kept (so it was ignored when saving JPEG files), and pasting those images cleared the black channel. The images are now blended on white, as the Imagick driver does (#1000, @mlocati)
- The Gmagick driver now handles the `jxl_quality` and `jxl_lossless` options (GraphicsMagick can't write lossless JPEG XL images: the highest quality is used instead), and when saving a JPEG XL image fails it tells that the cause may be the alpha channel (#999, @mlocati)
- Fix `usePalette()` from images with transparency to CMYK with the Gmagick driver: the transparency was kept, and the transparent areas were black in the saved JPEG files. The Gmagick and Imagick drivers now blend the image on white before converting the colors (#998, @mlocati)
- Fix the colors of the CMYK images whose transparency is removed by the Imagick driver (CMYK files with an alpha channel, and `usePalette()` from RGB to CMYK): the black was wrong with ImageMagick 6, and the transparent areas were dark instead of white with ImageMagick 7 (#997, @mlocati)
- Fix `save()`, `get()` and `show()` with the Imagick and Gmagick drivers: with some formats they changed the image in memory (for example, its colors were reduced to 256 after saving a GIF, it became black and white after saving a WBMP, and CMYK images became RGB), and `get()` made the image forget the path used by `save()` when called without a path (#995, @mlocati)
- Fix saving CMYK images as TIFF with the Imagick driver: the files were RGB (#994, @mlocati)
- Fix the black channel of the CMYK images created or loaded from a string with the Imagick driver and ImageMagick 6 (#996, @mlocati)
- Fix rotating CMYK images with the Imagick driver: the new areas were not filled with the background color, and they were dark instead of white when no background was specified (#993, @mlocati)
- Fix drawing with CMYK colors on CMYK images with the Imagick driver: the shapes and the texts were drawn with wrong colors (#992, @mlocati)
- Fix creating images with a CMYK color with the Imagick driver: the images were white instead of being filled with that color (#991, @mlocati)
- Add the `isFormatReadable()` method to the driver info: with the Imagick and Gmagick drivers, the supported formats may include formats that can't be read, for example PDF when Ghostscript is not installed (#990, @mlocati)
- Add the `isFormatWritable()` method to the driver info: with the Imagick and Gmagick drivers, the supported formats may include formats that can be read but not written (#989, @mlocati)
- Fix saving WebP images with the Imagick driver when the `webp_lossless` option is `false` (#978, @mlocati)
- Fix drawing polygons with the GD driver in PHP 8+ when the array of the coordinates has string keys (#971, @mlocati)
- Fix a PHP 8.1+ deprecation when the GD driver saves a new image to a path without extension and without the `format` option (#979, @mlocati)
- `AbstractImagine::checkPath()` now throws an InvalidArgumentException when it receives an object without a `__toString` method (#965, @mlocati)
- Color strings that aren't 3 or 6 hexadecimal digits, optionally preceded by a single `#`, are now rejected with an InvalidArgumentException: invalid characters were ignored, and multiple leading `#` were accepted (#962, @mlocati)
- Fix the number of elements of the `Imagine\Utils\Matrix` instances created with a non-integer width or height (#959, @mlocati)
- Fix the delay of animated images (Gmagick, Imagick) and the resolution in pixels per centimeter (GD): they were truncated instead of rounded, and PHP 8.1+ raised a deprecation (#956, @mlocati)
- The GD driver now throws a RuntimeException instead of a misleading InvalidArgumentException when it can't determine the size of a text (#954, @mlocati)
- Fix the colors created converting CMYK values to RGB and RGB values to CMYK: their components were floats, and the RGB ones were truncated instead of rounded (#952, @mlocati)
- Fix parsing color strings like `cmyk(a, b, c, d)`: with PHP 8 a `TypeError` was thrown instead of an `InvalidArgumentException`, and with PHP 7 they were accepted (#945, @mlocati)
- The layers now throw an exception if the class factory creates images that are not the ones of their driver (#932, @mlocati)
- The images now throw an exception if the class factory creates layers that are not the ones of their driver (#930, @mlocati)
- Fix `Point\Center`: `getX()` and `getY()` returned floats instead of integers (#928, @mlocati)
- Fix `ClassFactory::createLayers()` when the image is not of the requested driver: a PHP fatal error occurred instead of an exception being thrown (#925, @mlocati)
- Fix creating images with the GD driver using colors that are not RGB: a PHP fatal error occurred instead of an exception being thrown (#924, @mlocati)
- Fix the exception thrown by the `RelativeResize` filter for unsupported methods: its message did not contain the name of the method (#919, @mlocati)
- Fix the colors created by the Grayscale palette without specifying the alpha: they were fully transparent instead of opaque (#918, @mlocati)
- Add the `getLength()` method to the linear gradients (#917, @mlocati)
- Fix `fill()` with opaque gradients with the Imagick driver: the length of the gradients was ignored, and custom linear gradients were drawn as vertical ones (#917, @mlocati)
- Fix `fill()` with opaque horizontal gradients with the Imagick driver: the start and end colors were swapped (#916, @mlocati)
- Fix `blend()` of the Grayscale and CMYK palettes, and the gradients that use them: the Grayscale palette swapped the two colors when the first one was the lighter, and the CMYK palette added the two colors (#915, @EnzoLaurenceau)

### 1.6.2 (2026-12-28)
- Fix animated GIF images with transparent areas with the Imagick driver: parts of the frames were lost when resizing or cropping them, and all the frames were merged when saving them as a still image, which is now the first frame, as with the GD driver (#914, @Claniel)

### 1.6.1 (2026-12-16)
- Add transparency support to the Gmagick driver: colors with alpha, `paste()` with alpha, the `alpha_channel` save option, and the `max_colors` save option for transparent GIF images (#913, @mlocati)
- Fix the Imagick driver ignoring the alpha of the colors used to draw with some ImageMagick versions (#913, @mlocati)

### 1.6.0 (2026-12-15)
- Add the `alpha_channel` save option to the GD and Imagick drivers: besides always saving the alpha channel (the default), it's now possible to never save it, or to save it only when the image isn't fully opaque (#882, #884, @mlocati)
- Fix the GD driver leaving an output buffer open when `get()` fails (#884, @mlocati)
- Fix the GD driver washing a transparent destination into an opaque block when pasting an image at an alpha lower than 100; the opacity now scales the overlay's per-pixel alpha and composites alpha-aware instead of routing through `imagecopymerge()` (#881, @nlemoine)
- Fix the Imagick driver cropping the wrong area (in `crop()` and `thumbnail()`) of images that have a page offset, like PNG files with an `oFFs` chunk (#832, #885, @4rthem, @mlocati)
- Fix `Matrix` reading and writing the wrong cells of non-square matrices: the `Neighborhood` and `BorderDetection` filters altered the wrong pixels of images wider than tall (#844, #886, @mlocati)
- Fix the `Autorotate` filter leaving the original orientation in the metadata of the image and, with the Imagick and Gmagick drivers, in the saved files: the image was rotated again by applying the filter twice or by the applications that honour the EXIF orientation (#467, #887, @mlocati)
- Fix opening and saving images with paths handled by PHP stream wrappers (like `s3://...`): opening failed when cURL was available, saving failed with the Imagick and Gmagick drivers (#763, #888, @mlocati)
- Document all the exceptions thrown by `ImagineInterface::open()` and `ImagineInterface::read()` (#869, #890, @mlocati)
- Add support for coalescing layers to the Gmagick driver (#516, #891, @mlocati)
- Fix the Gmagick driver when saving animations: only one frame was saved, and the changes made to the layers were lost (#892, @mlocati)
- Fix the number of loops of the animated GIFs created with the `animated.loops` option: it depended on the driver (Gmagick, Imagick) and on the version of the underlying library (#893, @mlocati)
- The Gmagick driver now refuses to create animated WebP images: GraphicsMagick can't create them, and only the first frame was saved (#894, #897, @mlocati)
- The Gmagick and Imagick drivers now refuse to save animations when the file extension is the one of a format that can't be animated, as they already did when using the `format` option: only the first frame was saved, or one file for every frame (#895, @mlocati)
- The Imagick driver now refuses to create animated WebP images when ImageMagick can't create them (because its version is too old, or because it's compiled without the WebP mux library): one file for every frame was saved (#896, #898, @mlocati)
- Fix the colors of the images pasted with the Imagick and Gmagick drivers when the two images use different color profiles: the profiles were ignored, so the pasted colors looked washed out or too saturated (#435, #899, @mlocati)
- Fix `applyMask()` with the Gmagick driver: the image was replaced by the mask, instead of becoming transparent where the mask is white (#778, #900, @mlocati)
- Fix the colors of the images created with the Gmagick driver when GraphicsMagick is compiled with a quantum depth of 16 bits (for example, `#808080` became black) (#901, @mlocati)
- Fix `applyMask()` with the Imagick driver when the image already has partially transparent pixels: they became more opaque where the mask is darker than their transparency (#902, @mlocati)
- Fix the Gmagick driver ignoring the alpha of the color when creating images: they were always opaque (#903, @mlocati)
- Add the `max_colors` save option: it reduces the number of colors of PNG, GIF and BMP files, which are saved with a palette (for example, to create 8-bit PNG files) (#397, #904, @mlocati)
- Make the GD driver throw a `RuntimeException` instead of letting PHP stop with a fatal error when the `memory_limit` PHP setting surely doesn't leave enough memory to create or load an image (#856, #905, @mlocati)
- Fix `get()` of the Imagick and Gmagick drivers returning no data (`NULL` or an empty string) instead of throwing a `RuntimeException` when the library can't create images in the requested format, like HEIC with ImageMagick on Windows (#906, @mlocati)
- Fix the GD driver not being able to open XBM images (#906, @mlocati)
- Fix `show()` of the Gmagick driver refusing some supported formats (like AVIF, HEIC and JPEG XL): it used a fixed list of formats instead of the ones supported by the driver (#907, @mlocati)
- Add the TIFF format (`Format::ID_TIFF`, also known as `tif`): the Imagick and Gmagick drivers now list it among the supported formats when the library supports it, and `show()` accepts it (#501, #908, @mlocati)
- Add the JPEG 2000 format (`Format::ID_JP2`): the Imagick and Gmagick drivers now list it among the supported formats when the library supports it, and `show()` accepts it (#501, #909, @mlocati)
- Fix loading JPEG 2000 images from strings and streams with the Imagick driver and old ImageMagick versions (#909, @mlocati)
- Add the PDF format (`Format::ID_PDF`): the Imagick and Gmagick drivers now list it among the supported formats when the library supports it, and `show()` accepts it (reading PDF files requires Ghostscript) (#501, #910, @mlocati)
- Document that `ImagineInterface::font()` returns an `AbstractFont` (the type required by `DrawerInterface::text()`, which will accept any `FontInterface` in a future major version), and add examples about drawing text to the documentation (#493, #911, @mlocati)
- Test with PHP 8.5 and 8.6 (#912, @mlocati)

### 1.5.4 (2026-06-04)
- Fix imagick stale layers (#879, @nlemoine)
- Fix the Imagick driver deactivating the alpha channel in `effects()->grayscale()` (transparent pixels were encoded as opaque gray); it now uses the alpha-preserving grayscale image type, like `usePalette()` (#880, @nlemoine)

### 1.5.3 (2026-06-03)
- Fix the Imagick driver painting a "black box" when pasting an image with transparent areas at an alpha lower than 100; the opacity now scales the existing per-pixel alpha instead of overwriting it (#878, @nlemoine)
- Fix the Imagick driver inverting the alpha channel in `effects()->negative()` (an opaque image became fully transparent); it now excludes the alpha channel, matching the GD driver (#877, @nlemoine)

### 1.5.2 (2026-01-09)
- Do not call curl_close on PHP 8.0+ (#875, @dmaicher)

### 1.5.1 (2025-12-09)
- Don't call imagedestroy on PHP 8.5+ (#873, @mlocati)

### 1.5.0 (2024-12-03)
- Minimum supported PHP version raised from 5.5 to 7.1 (#865, @alexander-schranz)
- Fix PHP 8.4 deprecation warnings (#865, @alexander-schranz)
- The GD driver now supports resolution for PHP >= 7.2 (#813, #866, @gutocf, @mlocati)

### 1.4.0 (2024-11-10)
- If a file couldn't be found, we now throw a NotFoundException exception (#853, @playmono)
- Add support for webp_lossless to GD and GMagick (#858, @ausi)
- Use streams in ExifMetadataReader (#861, @ausi)
- WebP format now supports animation (#812, @Yoann-TYT)

### 1.3.5 (2023-06-07)
* Fix PHP 8.2 warnings with Point class (#847, @anovsiradj)

### 1.3.4 (2023-04-17)
* Let PHP automatically detect the preferred TLS version (#841, @radli)
* Add @return phpdoc to ReturnTypeWillChange methods (#846, @mlocati)

### 1.3.3 (2022-11-16)
* Fix invalid format MIME type definition (#835, @xdanik)

### 1.3.2 (2022-04-01)
* Workaround for a bug in PHP 7.3+opcache that causes segmentation faults (#826, #829, #828, @ausi, @mnocon, @mlocati)

### 1.3.1 (2022-03-15)
* Fix undefined variable $engineRawVersion in Imagick/Gmagick DriverInfo (#825, @fxbt)

### 1.3.0 (2022-03-15)
* Minimum PHP supported version is now 5.5 (#820, @PowerKiKi)
* Support AVIF, HEIC, and JXL in Imagick driver (#759, #765, @ausi)
* Support AVIF in GD driver (#791, @mlocati)
* Make the $filter parameter of the resize method invariant (#776, @mlocati)
* Ability to specify the alpha-blending of the GD drawer (#790, @mlocati)
* Add support for SINCFAST filter in Imagick driver (#823, @mlocati)
* Fix applyMask() for GD driver (#708, @ninze)
* Fix PHP 8.1 compatibility (#768, #791, @ausi, @mlocati)
* Fix error handling in grayscale() for Gmagick driver (#757, @dmitry-kulikov)
* Fix convolve() for Imagick driver (#775, @mlocati)
* Fix array retuned by histogram() method of GD and Imagick drivers (#797, @mlocati)
* Fix handling alpha channel in Imagick (#775, #798, @mlocati)
* New Driver\Info classes to inspect installed drivers (#802, #805, #806, @mlocati)
* Fix wrong load logic in Imagick (#807, @mlocati)

### 1.2.4 (2020-11-03)
* Fix PHP 8.0 compatibility, except gmagick - see  https://bugs.php.net/bug.php?id=80106 (#740, @ausi)
* Optimize reading EXIF metadata from local files (#741, @jorrit)
* Fix rotation with imagick (#734, @lashus @ausi)
* Fix saving multi-layer images (eg animated GIFs) as plain images with gmagick and imagick (#746, @alexander-schranz @mlocati)
* Fix gmagick not resolving the correct export format in some edge cases (#750, @ausi)

### 1.2.3 (2019-12-04)
* Handle jfif extension in GD driver (#727, @sylvain-msl-talkspirit)
* Improve detection of unsupported Exit Metadata Reader (#729, @mlocati, @ausi)

### 1.2.2 (2019-07-09)
* The GD driver can now load WebP files (#711, #718, @lashus, @ausi)
* Avoid calling `imageantialias` if it's not available (#713, @ahukkanen)

### 1.2.1 (2019-06-03)
* Silence call to `\Imagick::setImageOpacity()` in order to prevent deprecation error with Imagick 3.4.4 and ImageMagick 6 (#715, @samdark, @mlocati)

### 1.2.0 (2018-12-07)
* `ExifMetadataReader` now returns all the available metadata, not only EXIF and IFD0 (#701, @mlocati)

### 1.1.0 (2018-10-25)
* New `ImageInterface::THUMBNAIL_FLAG_NOCLONE` flag for `thumbnail()` to let it modify the original image instance in order to save memory (@mlocati)

### 1.0.2 (2018-10-24)
* Check that the Imagick PHP extension is not compiled using ImageMagick version 7.0.7-32 because it does not work correctly (@mlocati)

### 1.0.1 (2018-09-27)
* `Box` now rounds the width/height it receives (previously it discarded the decimal points) (@mlocati)

### 1.0.0 (2018-09-25)
* New `FontInterface` method: `wrapText` - split a text into multiple lines, so that it fits a specific width (@mlocati)  
  **BREAKING CHANGE** if you have your own `FontInterface` implementation, it now must implement `wrapText`
* Drawer methods can now accept a thickness of zero (@mlocati)
* Fix drawing unfilled chords with GD driver (@mlocati)
* Fix thickness drawing of unfilled chords with Imagick and Gmagick drivers (@mlocati)
* Fix handling of radius in `circle` method implementations (@mlocati)
* The `dissolve` method of `ColorInterface` normalizes the final value of alpha (@mlocati)  
  **BREAKING CHANGE** `dissolve` doesn't throw a `Imagine\Exception\InvalidArgumentException` anymore

### 1.0.0-alpha2 (2018-09-08)
* The `coalesce` method of `LayerInterface` instances now returns the LayerInterface itself (@mlocati)  
  **BREAKING CHANGE** if you have your own `LayerInterface` implementation, it now must return `$this`
* The `__toString` method has been added to `ColorInterface` since all its implementations have it (@mlocati)  
  **BREAKING CHANGE** if you have your own `ColorInterface` implementation, it now must implement `__toString`
* New Imagick save option: `optimize` if set, the size of animated GIF files is optimized (@mlocati)  
  **NOTE** Imagick requires that the image frames have the same size
* The `paste` method now accepts images not fully included in the destination image (@mlocati)  
  **BREAKING CHANGE** the paste method doesn't throw an OutOfBoundsException anymore
* Fix handling of PNG compression in Imagick `save` method (@mlocati)
* New drawer methods: `rectangle` and `circle` (@mlocati)  
  **BREAKING CHANGE** if you have your own implementation of `DrawerInterface` you should add these two new methods
* The `getChannelsMaxValue` method has been added to `PaletteInterface` (@mlocati)  
  **BREAKING CHANGE** if you have your own `PaletteInterface` implementation, it now must implement this new method

### 1.0.0-alpha1 (2018-08-28)
* Imagine is now tested under Windows too (@mlocati)
* Add support to webp image format (@chregu, @antoligy, @alexander-schranz)
* Add `Imagine\File\LoaderInterface` that allows loading remote images with any imaging driver (@mlocati).
  You can use your own `LoaderInterface` implementation so that you can for instance use curl or any other library.
* Fix some phpdoc issues (@mlocati)
* `flipHorizontally` and `flipVertically` methods of GD images is now much faster on PHP 5.5+ (@mlocati)
* Fix loading of PNG indexed images with GD (@mlocati)
* Loading indexed images with GD is now much faster on PHP 5.5+ (@mlocati)
* Add support to grayscale images with Gmagick (@mlocati)
* Add support to alpha channels of Gmagick images (@mlocati)
* Fix `getColorAt` method of Gmagick images (@mlocati)
* Add `getTransformations` to the `Autorotate` filter, so that you can get the list of transformations that should be applied to an image accordingly to the EXIF metadata (@mlocati)
* The metadata reader now doesn't throw exceptions or warnings (@lentex, @mlocati)
* Fix documentation (@ZhangChaoWN, @Mark-H, @mlocati)
* Fix pixel range issue with Gmagick image (@b-viguier)
* Fix `text` drawer method on Windows when using relative font file paths (@mlocati)
* Fix `box` font method on Windows when using relative font file paths (@mlocati)
* Fix crash on Windows when loading an image with Imagick (@mlocati)
* Fix generation of API documentation (@mlocati)
* Add `jpeg_sampling_factors` option when saving JPEG images (Gmagick/Imagick only) (@ausi)
* Add BMP as supported image format (@mlocati)
* Add support to new image type constants of Imagick (@ausi)
* Check that Imagick correctly supports profiles (@ausi)
* Add `setMetadataReader`/`getMetadataReader` to `ImagineInterface` (@mlocati)  
  **BREAKING CHANGE** if you have your own `ImagineInterface` implementation, it now must implement those two methods
* Fix creating Gmagick images with alpha colors when palette doesn't support alpha (@FractalizeR)
* Fix warning about deprecated clone method in copy method of Imagick images (@mlocati)
* Fix copy methods of Images (the original image and its new copy are now fully detached) (@mlocati)
* It's now possible to use `clone $image` as an alternative to `$image->copy()` (@mlocati)
* Add support to custom classes for `BoxInterface`, `MetadataReaderInterface`, `FontInterface`, `LoaderInterface`, `LayersInterface`, `ImageInterface` (@mlocati)  
  **BREAKING CHANGE** if you have your own `ImagineInterface` implementation, it now must implement the methods of `ClassFactoryAwareInterface`
* Add support for pasting with alpha for GD and Imagick (@AlloVince, @mlocati)
* Downscaling a `Box` until it reaches a dimension less than 1 returns a box with dimension of 1 instead of throwing an exception (@mlocati)    
  **BREAKING CHANGE** if you relied on `Box::scale` throwing an exception in this case
* New filters: `BlackWhite`, `BorderDetection`, `Negation`, `Neighborhood` (@rejinka)
* Minor optimization of filters based on `OnPixelBased` (@rejinka, @mlocati)
* Add flag to `thumbnail` to allow upscaling images (@vlakoff)  
   **BREAKING CHANGE** the `$mode` argument has been renamed to `$settings`, and it's now an integer (but old string values are accepted for backward compatibility). In this case the `ManipulatorInterface` constants `THUMBNAIL_INSET`, `THUMBNAIL_OUTBOUND` were changed from string values to integers.
* New filter: `brightness` (@lenybernard, @mlocati)
* New filter: `colvolve` available for all graphics libraries except gmagick with version prior to 2.0.1RC2 (@armatronic, @mlocati)
* Fix bug in Imagine\Image\Palette\RGB::blend() (@dmolineus, @mlocati)
* Autoload was moved from PSR-0 to PSR-4, and code files moved from `/lib/Imagine` to `/src` (@mlocati)

### 0.7.1 (2017-05-16)
* Remove Symfony PHPUnit bridge as dependency (@craue)

### 0.7.0 (2017-05-02)
* Fix memory usage on metadata reading (@Seldaek)
* PHP 7.1 support
* Latest Imagemagick compatibility (@jdewit)

### 0.6.3 (2015-09-19)
* Fix wrong array_merge when calling Transformation::getFilters without filters
* Add export-ignore git attribute (@Benoth)
* Fix docblocks (@Sm0ke0ut and @norkunas)
* Fix animated gif loop length options (@jygaulier)
* Multiple tweaks for the repository and travis builds (@localheinz, @vrkansagara and @dunzun)
* Fix metadata extraction from streams (@armatronic)
* Fix autorotation (@tarleb)
* Load exifmetadata reader whenever possible
* Add metadata getter

### 0.6.2 (2014-11-11)
* Stripping image containing an invalid ICC profile fails
* MetadataBag now implements \Countable
* Fix wrong array_merge in MetadataBag giving invalid results with HTTP resources (@javaguirre)
* Fix Imagick merge strategy (@GrahamCampbell)
* Fixed various alpha issues (@RadekDvorak)
* Fix Image cloning on HHVM (@RdeWilde)
* Fix exception on invalid file using GD driver (@vlakoff).
* Fix ImageInterface::getSize on animated GIFs (@sokac)

### 0.6.1 (2014-06-16)
* Fix invalid namespace usage (#336 @csanquer).

### 0.6.0 (2014-06-13)
* BC break: Colors are now provided through the PaletteInterface. Any call
  to previous Imagine\Image\Color constructor must be removed and use the
  palette provided by Imagine\Image\ImageInterface::getPalette to create
  colors.
* BC break : Animated GIF default delay is no longer 800ms but null. This
  avoids resettings a delay on animated image.
* Add support for ICC profiles
* Add support for CMYK and grayscale colorspace images.
* Add filter argument to ImageInterface::thumbnail method.
* Add priority to filters (@Richtermeister).
* Add blur effect (@Nokrosis).
* Rename "quality" option to "jpeg_quality" and apply it only to JPEG files (@vlakoff).
* Add "png_compression_level" option (@vlakoff).
* Rename "filters" option to "png_compression_filter" (@vlakoff).
* Deprecate `quality` and `filters` ManipulatorInterface::save options, use
  `jpeg_quality`, `png_compression_level` and `png_compression_filter` instead.
* Add support for alpha blending in GD drawer (@salem).
* Add width parameter to Drawer::text (@salemgolemugoo).
* Add NotSupportedException when a driver does not support an operation (@rouffj).
* Add support for metadata.
* Fix #158: GD alpha detection + Color::isOpaque are broken.
* Fix color extraction for non-RGB palettes.

### 0.5.0 (2013-07-10)
* Add `Layers::coalesce`.
* Add filter option to `ImageInterface::resize`.
* Add sharpen effect.
* Add interlace support.
* `LayersInterface` now extends `ArrayAccess`, gives support for animated gifs.
* Remove Imagick and Gmagick flatten after composite.
* Fix pixel opacity reading in `Gmagick::histogram`.
* Deprecate pear channel installation.
* Deprecate phar installation.

### 0.4.1 (2012-12-13)
* Lazy-load GD layers.

### 0.4.0 (2012-12-10)
* Add support for image Layers.
* Add Colorize effect.
* Add documentation for the Grayscale effect.
* Port RelativeResize filter from JmikolaImagineBundle.

### 0.3.1 (2012-11-12)
* Add Grayscale effect.
* `Drawer::text` position fix.

### 0.3.0 (2012-07-28)
* Add configurable border thickness to drawer interface and implementations.
* Add `ImageInterface`::strip.
* Add Canvas filter.
* Add resolution option on image saving.
* Add Grayscale filter.
* Add sami API documentation.
* Add compression quality to Gmagick.
* Add effects API.
* Add method to get pixel at point in Gmagick.
* Ensure valid background color in rotations.
* Fill lines with color to prevent semi-transparency issues.
* Use `Imagick::resizeImage` instead of `Imagick::thumbnailImage` for resizing.
* Fix PNG transparency on save ; do not flatten if not necessary.

### 0.2.8 (2011-11-29)
* Add support for Travis CI.

### 0.2.7 (2011-11-17)
* Use composer for autoloading.

### 0.2.6 (2011-11-09)
* Documentation enhancements.

### 0.2.5 (2011-10-29)
* Add PEAR support.
* Documentation enhancements.

### 0.2.4 (2011-10-17)
* Add imagine.phar, phar and rake tasks.
* Add `ImagineInterface::read` to read from a stream resource.
* Documentation enhancements.
* Fix gifs transparency issues.

### 0.2.3 (2011-10-16)
* Documentation enhancements.

### 0.2.2 (2011-10-16)
* Documentation enhancements.

### 0.2.1 (2011-10-15)
* Add `PointInterface::move`.
* `BoxInterface::scale` can accept floats.
* Set antialias mode for GD images.
* Fix png compression.

### 0.2.0 (2011-10-06)
* Add `Imagine\Fill\Gradient\Linear::getStart`/`getEnd`.
* Add `Imagine\Image\Color::isOpaque`.
* Add Gmagick transparency exceptions.
* Add support for transparency for gif export.
* Add widen/heighten methods for easy scaling to target width/height.
* Add functionals tests to unit test thumbnails creation.
* Add the ability to use hexadecimal notation for `Imagine\Image\Color` construction.
* Implement fast linear gradient for Imagick.
* Remove lengthy image histogram comparisons.
* Extract `ManipulatorInterface` from `ImageInterface`.
* Switch methods to final.
* New method `ImageInterface::getColorAt`.
* Introduce `ImagineAware` abstract filter class.

### 0.1.5 (2011-05-18)
* Fix bug in GD rotate.

### 0.1.4 (2011-03-21)
* Add environment check to gracefuly skip test.

### 0.1.3 (2011-03-21)
* Improve api docs.
* Extract `FontInterface`.

### 0.1.2 (2011-03-21)
* Add check for GD.

### 0.1.1 (2011-03-21)
* Add rounding and fixed thumbnail logic.

### 0.1.0 (2011-03-14)
* First tagged version.
