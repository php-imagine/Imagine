# Format samples

White 16x16 images, one per file format: the Imagick and Gmagick drivers read them to check if the graphics library can decode a format.

They have been created for this project with the Imagick extension:

```php
$imagick = new Imagick();
$imagick->newImage(16, 16, new ImagickPixel('#fff'));
$imagick->setImageFormat($format);
$imagick->stripImage();
file_put_contents("sample.{$format}", $imagick->getImageBlob());
```

- `sample.jxl`: ImageMagick 7.1.0-18
- all the other files: ImageMagick 7.1.0-8

Images smaller than 16x16 are not suitable: the AVIF ones are decoded with a wrong size.
