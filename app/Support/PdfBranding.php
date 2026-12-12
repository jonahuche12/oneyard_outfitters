<?php

namespace App\Support;

/** Logo for generated PDFs: downsized once, embedded as a data URI, never fatal. */
class PdfBranding
{
    private static array $cache = [];

    public static function logoDataUri(?string $path = null, int $maxWidth = 240): ?string
    {
        $path ??= public_path('images/oneyard/oneyard_logo.png');
        $key = $path.'|'.$maxWidth;

        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }

        return self::$cache[$key] = self::build($path, $maxWidth);
    }

    private static function build(string $path, int $maxWidth): ?string
    {
        if (! is_file($path) || ! function_exists('imagecreatefrompng')) {
            return null;
        }

        $src = @imagecreatefrompng($path);

        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $nw = min($w, $maxWidth);
        $nh = (int) max(1, round($h * $nw / $w));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($dst, null, 9);
        $png = (string) ob_get_clean();

        return $png === '' ? null : 'data:image/png;base64,'.base64_encode($png);
    }
}
