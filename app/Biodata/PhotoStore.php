<?php

namespace App\Biodata;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Redraws the picture as a small JPEG, so only pixels are kept, outside the public folder. */
class PhotoStore
{
    private const MAX_PIXELS = 40_000_000;

    private const MAX_SIDE = 700;

    public function store(string $bytes): ?string
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] < 40 || $size[1] < 40 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }

        $scale = min(1, self::MAX_SIDE / max($size[0], $size[1]));
        [$width, $height] = [(int) round($size[0] * $scale), (int) round($size[1] * $scale)];
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        ob_start();
        imagejpeg($canvas, null, 85);
        $path = 'photos/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }
}
