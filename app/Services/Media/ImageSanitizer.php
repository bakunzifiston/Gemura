<?php

namespace App\Services\Media;

use Illuminate\Validation\ValidationException;

/**
 * Decodes an uploaded image with GD and writes a fresh JPEG: only pixel data survives, so EXIF/GPS
 * metadata and any payload hidden in the file are gone. Oversized images are scaled down.
 */
class ImageSanitizer
{
    public const MAX_EDGE = 1600;

    public const MAX_SOURCE_EDGE = 8000;

    /**
     * @throws ValidationException
     */
    public function toJpeg(string $file, string $field = 'photo'): string
    {
        $info = @getimagesize($file);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] > self::MAX_SOURCE_EDGE || $info[1] > self::MAX_SOURCE_EDGE) {
            $this->invalid($field);
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            default => @imagecreatefromwebp($file),
        };

        if ($image === false) {
            $this->invalid($field);
        }

        $scale = min(1, self::MAX_EDGE / max($info[0], $info[1]));

        if ($scale < 1) {
            $image = imagescale($image, (int) round($info[0] * $scale), (int) round($info[1] * $scale));
        }

        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($flat, null, 85);

        return (string) ob_get_clean();
    }

    private function invalid(string $field): never
    {
        throw ValidationException::withMessages([$field => __('validation.image', ['attribute' => $field])]);
    }
}
