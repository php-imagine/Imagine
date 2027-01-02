# ICC profiles created for this project

## sGray.icc

The default profile of the grayscale palette: a gray display profile with the tone curve of sRGB and the D50 white point.
Converting an image between this profile and sRGB keeps its neutral colors as they are.

It has been created for this project with this PHP code:

```php
function s15Fixed16($value)
{
    return pack('N', (int) round($value * 65536));
}

$description = 'sGray (gray with the sRGB tone curve)';
$points = 1024;
$curve = '';
for ($index = 0; $index < $points; $index++) {
    $value = $index / ($points - 1);
    $luminance = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    $curve .= pack('n', (int) round($luminance * 65535));
}
$d50 = s15Fixed16(0.9642) . s15Fixed16(1) . s15Fixed16(0.8249);
$tags = [
    'desc' => "desc\0\0\0\0" . pack('N', strlen($description) + 1) . $description . str_repeat("\0", 1 + 4 + 4 + 2 + 1 + 67),
    'wtpt' => "XYZ \0\0\0\0" . $d50,
    'kTRC' => "curv\0\0\0\0" . pack('N', $points) . $curve,
    'cprt' => "text\0\0\0\0Created for the Imagine project, MIT license\0",
];
$offset = 128 + 4 + 12 * count($tags);
$tagTable = pack('N', count($tags));
$tagData = '';
foreach ($tags as $signature => $tag) {
    $tagTable .= $signature . pack('NN', $offset, strlen($tag));
    $tag = str_pad($tag, (strlen($tag) + 3) & ~3, "\0");
    $tagData .= $tag;
    $offset += strlen($tag);
}
// size, CMM, version 2.1, class, color space, connection space, date, signature
$header = pack('N', $offset) . "\0\0\0\0" . pack('N', 0x02100000) . 'mntrGRAYXYZ ' . pack('n6', 2027, 1, 2, 0, 0, 0) . 'acsp';
// platform, flags, manufacturer, model, attributes, rendering intent, illuminant
$header .= str_repeat("\0", 4 + 4 + 4 + 4 + 8 + 4) . $d50;
file_put_contents('sGray.icc', str_pad($header, 128, "\0") . $tagTable . $tagData);
```
