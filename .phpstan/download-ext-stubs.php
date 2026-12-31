<?php

// TEMPORARY: PHPStan bundles incomplete definitions of the gmagick and imagick extensions.
// Download the complete ones, until PHPStan bundles them:
// - gmagick: https://github.com/JetBrains/phpstorm-stubs/pull/1978
// - imagick: https://github.com/JetBrains/phpstorm-stubs/pull/1979

$files = array(
    'gmagick.php' => '78f4d9a1301b813145c4872ac54285d633e4aa06/gmagick/gmagick.php',
    'imagick.php' => '4537d519cdd6e4ba8a76412691d98c8eb21d71b8/imagick/imagick.php',
);

$directory = __DIR__ . '/ext-stubs';
if (!is_dir($directory) && !mkdir($directory)) {
    fwrite(STDERR, "Failed to create the directory {$directory}\n");
    exit(1);
}
foreach ($files as $name => $path) {
    $contents = file_get_contents("https://raw.githubusercontent.com/JetBrains/phpstorm-stubs/{$path}");
    if ($contents === false || file_put_contents("{$directory}/{$name}", $contents) === false) {
        fwrite(STDERR, "Failed to download {$name}\n");
        exit(1);
    }
}
