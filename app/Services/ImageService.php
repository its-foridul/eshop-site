<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves website photos on the public disk. Big phone photos are made smaller
 * (JPEG, max 1200 px) so the site stays fast on mobile data.
 */
class ImageService
{
    public function store(UploadedFile $file, string $folder = 'products', int $maxSize = 1200): string
    {
        $resized = $this->resize($file->getRealPath(), $maxSize);

        if ($resized === null) {
            return $file->store($folder, 'public');
        }

        $path = $folder.'/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, $resized);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function resize(string $source, int $maxSize): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($source);
        $image = @imagecreatefromstring((string) file_get_contents($source));

        if (! $info || ! $image) {
            return null;
        }

        [$width, $height] = $info;
        $scale = min(1, $maxSize / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        // White background so transparent PNGs don't turn black.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 85);
        return (string) ob_get_clean();
    }
}
